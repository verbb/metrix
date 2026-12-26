<?php

declare(strict_types=1);

use craft\web\Response as WebResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\auth\exceptions\OAuthTokenRefreshException;
use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Fathom;
use verbb\metrix\widgets\Counter;

// The dashboard shows the reconnect message on the widget and keeps other errors behind Details. The message is
// translated, so the widget-data action marks it for the browser.

beforeEach(function() {
    $this->reconnectTransaction = Craft::$app->getDb()->beginTransaction();
    $this->reconnectServices = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->reconnectServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }
});

afterEach(function() {
    $this->reconnectTransaction->rollBack();

    foreach ($this->reconnectServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('marks only a lost connection as needing a reconnect', function(mixed $providerAnswer, bool $reconnect) {
    $suffix = bin2hex(random_bytes(5));
    $source = new Fathom(['name' => 'Reconnect source ' . $suffix, 'handle' => 'reconnectSource' . $suffix, 'apiKey' => 'fixture', 'siteId' => 'fixture']);
    $view = new View(['name' => 'Reconnect view ' . $suffix, 'handle' => 'reconnectView' . $suffix]);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    $widget = new Counter(['canonicalMetric' => 'visitors', 'inheritPeriod' => true]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();

    // Widgets resolve their source through the service, so the provider answer is mocked on that instance.
    $source = Metrix::$plugin->getSources()->getSourceById($source->id);
    $config = $source->getClient()->getConfig();
    $config['handler'] = HandlerStack::create(new MockHandler([$providerAnswer]));
    (new ReflectionProperty(CredentialsSource::class, '_client'))->setValue($source, new Client($config));

    AdminUser::login();
    CpRequestContext::activate('actions/metrix/dashboard/widget-data', 'GET');
    // The app keeps one response across tests, so start from a clean one to read this action's status.
    Craft::$app->set('response', Craft::createObject(WebResponse::class));
    Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
    Craft::$app->getRequest()->setQueryParams(['id' => $widget->id]);
    $response = (new DashboardController('dashboard', Metrix::$plugin))->runAction('widget-data');

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data['reconnect'] ?? false)->toBe($reconnect)
        ->and($response->data['message'] ?? '')->not->toBe('');
})->with([
    'a rejected refresh token' => [new OAuthTokenRefreshException('Fixture refresh token rejected'), true],
    'a forbidden request' => [new Response(403, ['Content-Type' => 'application/json'], '{"error":"forbidden"}'), false],
    'a provider outage' => [new Response(503, ['Content-Type' => 'application/json'], '{"error":"maintenance"}'), false],
]);
