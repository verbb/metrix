<?php

declare(strict_types=1);

use craft\web\Response as WebResponse;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\auth\Auth;
use verbb\auth\exceptions\OAuthTokenRefreshException;
use verbb\auth\models\Token;
use verbb\metrix\Metrix;
use verbb\metrix\base\Source;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\widgets\Counter;

// Once an OAuth connection has expired or been disconnected, its token is deleted. Every widget on the source then asks
// for a reconnect until someone connects it again, not only the request that found the token had expired.

// A custom source whose provider says its token is dead in a normal answer, so Auth doesn't find out or delete it.
class RevokedTokenSource extends GoogleAnalytics
{
    public bool $useOwnClient = false;

    public function fetchConnection(): bool
    {
        try {
            $answer = $this->useOwnClient ? ['status' => 'revoked'] : $this->request('GET', 'https://fixture.invalid/me');

            if (($answer['status'] ?? null) === 'revoked') {
                throw new OAuthTokenRefreshException('The provider revoked this token.');
            }

            return true;
        } catch (Throwable $e) {
            self::apiError($this, $e);
        }

        return false;
    }
}

beforeEach(function() {
    $this->expiredTransaction = Craft::$app->getDb()->beginTransaction();
    $this->expiredServices = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->expiredServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    $suffix = bin2hex(random_bytes(5));
    $source = new GoogleAnalytics([
        'enabled' => true,
        'name' => 'Expired source ' . $suffix,
        'handle' => 'expiredSource' . $suffix,
        'clientId' => 'fixture',
        'clientSecret' => 'fixture',
        'accountId' => 'accounts/1',
        'propertyId' => 'properties/1',
    ]);
    $view = new View(['name' => 'Expired view ' . $suffix, 'handle' => 'expiredView' . $suffix]);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    // A Common metric takes its label from Metrix, so no property metadata is requested or cached.
    $widget = new Counter(['canonicalMetric' => 'visitors', 'inheritPeriod' => true]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    $this->expiredWidgetId = $widget->id;

    // Widgets resolve their source through the service, so the provider is mocked on that instance. Google's token
    // endpoint rejects the refresh token and its other APIs refuse access, all in memory.
    $this->expiredSource = Metrix::$plugin->getSources()->getSourceById($source->id);
    $this->expiredHistory = [];
    $handler = HandlerStack::create(function(RequestInterface $request) {
        $json = ['Content-Type' => 'application/json'];

        return Create::promiseFor(str_ends_with($request->getUri()->getPath(), '/token')
            ? new Response(400, $json, '{"error":"invalid_grant","error_description":"Token has been expired or revoked."}')
            : new Response(403, $json, '{"error":{"code":403,"message":"Fixture access refused","status":"PERMISSION_DENIED"}}'));
    });
    $handler->push(Middleware::history($this->expiredHistory));
    $this->expiredSource->getOAuthProvider()->setHttpClient(new Client(['handler' => $handler]));

    // Stored the way the OAuth callback stores it.
    $this->expiredConnect = function(int $expires): void {
        Auth::getInstance()->getTokens()->upsertToken(new Token([
            'ownerHandle' => 'metrix',
            'providerType' => GoogleAnalytics::class,
            'tokenType' => Token::TOKEN_TYPE_OAUTH2,
            'reference' => (string)$this->expiredSource->id,
            'accessToken' => 'fixture-access',
            'refreshToken' => 'fixture-refresh',
            'expires' => (string)$expires,
        ]));
    };

    // Swaps in a connected custom source that Auth has no complaint about.
    $this->expiredUseRevokedSource = function(): void {
        $suffix = bin2hex(random_bytes(5));
        $this->expiredSource = new RevokedTokenSource([
            'enabled' => true,
            'name' => 'Revoked source ' . $suffix,
            'handle' => 'revokedSource' . $suffix,
            'clientId' => 'fixture',
            'clientSecret' => 'fixture',
            'accountId' => 'accounts/1',
            'propertyId' => 'properties/1',
        ]);
        $this->expiredSource->getOAuthProvider()->setHttpClient(new Client(['handler' => HandlerStack::create(fn(RequestInterface $request) => Create::promiseFor(
            new Response(200, ['Content-Type' => 'application/json'], '{"status":"revoked"}'),
        ))]));
        expect(Metrix::$plugin->getSources()->saveSource($this->expiredSource))->toBeTrue();
        ($this->expiredConnect)(time() + 3600);
    };

    $this->expiredLoad = function(): WebResponse {
        CpRequestContext::activate('actions/metrix/dashboard/widget-data', 'GET');
        // The app keeps one response across tests, so start from a clean one to read this action's status.
        Craft::$app->set('response', Craft::createObject(WebResponse::class));
        Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
        Craft::$app->getRequest()->setQueryParams(['id' => $this->expiredWidgetId]);

        return (new DashboardController('dashboard', Metrix::$plugin))->runAction('widget-data');
    };

    AdminUser::login();
});

afterEach(function() {
    $this->expiredTransaction->rollBack();

    foreach ($this->expiredServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('keeps asking for a reconnect on loads after the connection expired', function() {
    ($this->expiredConnect)(time() - 60);
    ($this->expiredLoad)();
    expect($this->expiredSource->isConnected())->toBeFalse();
    $requests = count($this->expiredHistory);

    $response = ($this->expiredLoad)();

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($this->expiredHistory)->toHaveCount($requests)
        ->and($response->data['message'] ?? '')->toContain('needs to be reconnected');
});

it('asks for a reconnect after someone disconnects the source', function() {
    ($this->expiredConnect)(time() + 3600);
    Auth::getInstance()->getTokens()->deleteTokenByOwnerReference('metrix', (string)$this->expiredSource->id);

    $response = ($this->expiredLoad)();

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($this->expiredHistory)->toBe([])
        ->and($response->data['message'] ?? '')->toContain('needs to be reconnected');
});

it('asks for a reconnect on the load that finds the connection expired', function() {
    ($this->expiredConnect)(time() - 60);
    $response = ($this->expiredLoad)();

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data['message'] ?? '')->toContain('needs to be reconnected')
        ->and($this->expiredHistory)->toHaveCount(1)
        ->and($this->expiredSource->isConnected())->toBeFalse();
});

it('keeps a new connection made after a lookup without one', function() {
    // `craft mcp/serve` keeps a source between calls, and Google Analytics remembers failed metadata lookups on it.
    $source = $this->expiredSource;
    $source->propertyId = 'properties/' . bin2hex(random_bytes(5));
    $source->getOAuthProvider()->setHttpClient(new Client(['handler' => HandlerStack::create(fn(RequestInterface $request) => Create::promiseFor(
        new Response(200, ['Content-Type' => 'application/json'], '{"metrics":[{"uiName":"Sessions","apiName":"sessions"}],"dimensions":[]}'),
    ))]));
    $widget = new Counter(['metric' => 'sessions', 'inheritPeriod' => true]);
    $widget->setSource($source);

    // Without a connection, the label falls back to the metric's name.
    expect($widget->getMetricLabel())->toBe('sessions');

    ($this->expiredConnect)(time() + 3600);

    expect($widget->getMetricLabel())->toBe('Sessions')
        ->and($source->isConnected())->toBeTrue();
});

it('keeps a new connection when an older failure is handled after it', function() {
    ($this->expiredConnect)(time() - 60);
    $failure = null;

    try {
        $this->expiredSource->request('GET', 'https://fixture.invalid/report');
    } catch (Throwable $e) {
        $failure = $e;
    }

    // Auth deletes the rejected token before it throws, but waits for this test's transaction, so delete it here.
    Auth::getInstance()->getTokens()->deleteTokenByOwnerReference('metrix', (string)$this->expiredSource->id);
    expect(Source::isOAuthReconnectFailure($failure))->toBeTrue()
        ->and($this->expiredSource->isConnected())->toBeFalse();

    ($this->expiredConnect)(time() + 3600);
    Source::apiError($this->expiredSource, $failure, false);

    expect($this->expiredSource->isConnected())->toBeTrue();
});

it('disconnects a custom source that finds out its token is dead', function(bool $useOwnClient) {
    ($this->expiredUseRevokedSource)();
    $this->expiredSource->useOwnClient = $useOwnClient;
    expect($this->expiredSource->isConnected())->toBeTrue();

    expect(fn() => $this->expiredSource->fetchConnection())->toThrow(Exception::class, 'needs to be reconnected')
        ->and($this->expiredSource->isConnected())->toBeFalse();
})->with([
    'through request()' => [false],
    'with its own client' => [true],
]);

it('keeps a new connection when a custom source’s older failure is handled after it', function() {
    ($this->expiredUseRevokedSource)();
    $failure = null;

    try {
        $this->expiredSource->fetchConnection();
    } catch (Throwable $e) {
        $failure = $e;
    }

    expect($this->expiredSource->isConnected())->toBeFalse();
    ($this->expiredConnect)(time() + 3600);
    Source::apiError($this->expiredSource, $failure, false);

    expect($this->expiredSource->isConnected())->toBeTrue();
});

it('doesn’t ask for a reconnect when a working connection is refused', function() {
    ($this->expiredConnect)(time() + 3600);
    $response = ($this->expiredLoad)();

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data['message'] ?? '')->toContain('Fixture access refused')->not->toContain('needs to be reconnected')
        ->and($this->expiredSource->isConnected())->toBeTrue();
});

it('sends client credentials requests without a stored token', function() {
    // These sources fetch a token for each request, so they never store one.
    $source = new class(['clientId' => 'fixture', 'clientSecret' => 'fixture']) extends GoogleAnalytics {
        public function getGrant(): string
        {
            return 'client_credentials';
        }
    };
    $history = [];
    $handler = HandlerStack::create(fn(RequestInterface $request) => Create::promiseFor(new Response(
        200,
        ['Content-Type' => 'application/json'],
        str_ends_with($request->getUri()->getPath(), '/token') ? '{"access_token":"fixture-access","token_type":"Bearer"}' : '{"rows":[]}',
    )));
    $handler->push(Middleware::history($history));
    $source->getOAuthProvider()->setHttpClient(new Client(['handler' => $handler]));

    expect($source->request('GET', 'https://fixture.invalid/report'))->toBe(['rows' => []])
        ->and($history)->toHaveCount(2)
        ->and($history[1]['request']->getHeaderLine('Authorization'))->toBe('Bearer fixture-access');
});
