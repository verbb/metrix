<?php

declare(strict_types=1);

use craft\web\Response as WebResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Realtime;

use yii\mutex\Mutex;

// Realtime widgets keep polling after a failure that could clear up by itself and stop after any other. The widget-data
// action marks a provider that can't be reached or is overloaded as retryable, and leaves every other failure as it was.

beforeEach(function() {
    $this->failureTransaction = Craft::$app->getDb()->beginTransaction();
    $this->failureServices = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->failureServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    $suffix = bin2hex(random_bytes(5));
    $source = new Umami(['name' => 'Realtime failure source ' . $suffix, 'handle' => 'realtimeFailure' . $suffix, 'apiKey' => 'fixture', 'websiteId' => 'realtime-failure-site']);
    $view = new View(['name' => 'Realtime failure view ' . $suffix, 'handle' => 'realtimeFailureView' . $suffix]);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    $widget = new Realtime(['width' => 1]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();

    // Widgets resolve their source through the service, so the provider answer is mocked on that instance.
    $this->failureSource = Metrix::$plugin->getSources()->getSourceById($source->id);
    $this->failureWidgetId = $widget->id;

    AdminUser::login();

    $this->requestRealtimeData = function(mixed $providerAnswer): WebResponse {
        $handler = HandlerStack::create(new MockHandler([$providerAnswer]));
        ProviderUrl::setResolver(static fn() => ['93.184.216.34']);

        try {
            $config = $this->failureSource->getClient()->getConfig();
        } finally {
            ProviderUrl::setResolver(null);
        }

        $config['handler'] = $handler;
        (new ReflectionProperty(CredentialsSource::class, '_client'))->setValue($this->failureSource, new Client($config));

        CpRequestContext::activate('actions/metrix/dashboard/widget-data', 'GET');
        // The app keeps one response across tests, so start from a clean one to read this action's status.
        Craft::$app->set('response', Craft::createObject(WebResponse::class));
        Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
        Craft::$app->getRequest()->setQueryParams(['id' => $this->failureWidgetId]);

        return (new DashboardController('dashboard', Metrix::$plugin))->runAction('widget-data');
    };
});

afterEach(function() {
    $this->failureTransaction->rollBack();

    foreach ($this->failureServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('marks a provider that is down, overloaded or unreachable as retryable', function(mixed $providerAnswer) {
    $response = ($this->requestRealtimeData)($providerAnswer);

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data['retryable'] ?? null)->toBeTrue()
        ->and($response->data['message'] ?? '')->not->toBe('');
})->with([
    'a provider server error' => [new Response(502, ['Content-Type' => 'text/html'], '<html><body>Bad gateway</body></html>')],
    'a provider outage' => [new Response(503, ['Content-Type' => 'application/json'], '{"error":"maintenance"}')],
    'a provider rate limit' => [new Response(429, ['Content-Type' => 'application/json'], '{"error":"too many requests"}')],
    'a connection failure' => [new ConnectException('Could not resolve host', new Request('GET', 'https://api.example.test/active'))],
]);

it('marks a poll that gave up waiting for another request’s lock as retryable', function() {
    $mutex = Craft::$app->get('mutex');
    Craft::$app->set('mutex', new class extends Mutex {
        protected function acquireLock($name, $timeout = 0): bool
        {
            return !str_starts_with($name, 'metrix:widget-data:');
        }

        protected function releaseLock($name): bool
        {
            return true;
        }
    });

    try {
        $response = ($this->requestRealtimeData)(new Response(200, ['Content-Type' => 'application/json'], '{"visitors":4}'));
    } finally {
        Craft::$app->set('mutex', $mutex);
    }

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data['message'] ?? '')->toBe('The widget data is already being refreshed. Please try again.')
        ->and($response->data['retryable'] ?? null)->toBeTrue();
});

it('doesn’t mark a provider rejecting the request as retryable', function(mixed $providerAnswer) {
    $response = ($this->requestRealtimeData)($providerAnswer);

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data)->not->toHaveKey('retryable')
        ->and($response->data['message'] ?? '')->not->toBe('');
})->with([
    'a missing website' => [new Response(404, ['Content-Type' => 'application/json'], '{"error":"not found"}')],
    'a forbidden request' => [new Response(403, ['Content-Type' => 'application/json'], '{"error":"forbidden"}')],
]);

it('doesn’t mark a disabled source as retryable', function() {
    $this->failureSource->enabled = false;
    $response = ($this->requestRealtimeData)(new Response(200, ['Content-Type' => 'application/json'], '{"visitors":4}'));

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data)->not->toHaveKey('retryable');
});

it('returns realtime data when the provider answers', function() {
    $response = ($this->requestRealtimeData)(new Response(200, ['Content-Type' => 'application/json'], '{"visitors":4}'));

    expect($response->statusCode)->toBe(200, json_encode($response->data));
});
