<?php

declare(strict_types=1);

use craft\web\Response as WebResponse;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\exceptions\ProviderLookupException;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Realtime;

use yii\base\InvalidArgumentException;

// Self-hosted providers look up their own address before Guzzle sends anything. The lookup is faked here, and it stops
// every request before a client exists, so nothing can reach a provider.

beforeEach(function() {
    $this->lookupTransaction = Craft::$app->getDb()->beginTransaction();
    $this->lookupServices = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->lookupServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }
});

afterEach(function() {
    ProviderUrl::setResolver(null);
    $this->lookupTransaction->rollBack();

    foreach ($this->lookupServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

/** Polls a Realtime widget once, with the addresses that the lookup finds. */
function providerLookupPoll(string $type, array $addresses): WebResponse
{
    $suffix = bin2hex(random_bytes(5));
    $source = new $type(['name' => 'Lookup source ' . $suffix, 'handle' => 'lookup' . $suffix, 'apiKey' => 'fixture', 'baseUrl' => 'https://provider.invalid/']);
    $source->{$type === Umami::class ? 'websiteId' : 'siteId'} = 'lookup.invalid';
    $view = new View(['name' => 'Lookup view ' . $suffix, 'handle' => 'lookupView' . $suffix]);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    $widget = new Realtime(['width' => 1]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();

    AdminUser::login();
    CpRequestContext::activate('actions/metrix/dashboard/widget-data', 'GET');
    // The app keeps one response across tests, so start from a clean one to read this action's status.
    Craft::$app->set('response', Craft::createObject(WebResponse::class));
    Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
    Craft::$app->getRequest()->setQueryParams(['id' => $widget->id]);
    ProviderUrl::setResolver(static fn() => $addresses);

    return (new DashboardController('dashboard', Metrix::$plugin))->runAction('widget-data');
}

it('marks a realtime poll whose address lookup failed as retryable', function(string $type) {
    $response = providerLookupPoll($type, []);

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data['retryable'] ?? null)->toBeTrue(json_encode($response->data))
        ->and($response->data['message'] ?? '')->toBe('The provider URL’s address couldn’t be found. Check the URL, or try again later.');
})->with([Umami::class, Plausible::class]);

it('doesn’t mark a refused address as retryable', function(string $type) {
    $response = providerLookupPoll($type, ['10.0.0.5']);

    expect($response->statusCode)->toBe(400, json_encode($response->data))
        ->and($response->data)->not->toHaveKey('retryable')
        ->and($response->data['message'] ?? '')->toBe('The provider URL is not a permitted remote address.');
})->with([Umami::class, Plausible::class]);

it('refuses the same URLs as before, and only names a failed lookup differently', function(string $url, array $addresses, string $exception) {
    ProviderUrl::setResolver(static fn() => $addresses);
    $caught = null;

    try {
        ProviderUrl::requestOptions($url);
    } catch (InvalidArgumentException $e) {
        $caught = $e;
    }

    expect($caught)->not->toBeNull()
        ->and($caught::class)->toBe($exception);
})->with([
    'no address' => ['https://analytics.example.test', [], ProviderLookupException::class],
    'private address' => ['https://analytics.example.test', ['10.0.0.5'], InvalidArgumentException::class],
    'one private address of two' => ['https://analytics.example.test', ['93.184.216.34', '127.0.0.1'], InvalidArgumentException::class],
    'metadata hostname without an address' => ['http://metadata.google.internal', [], InvalidArgumentException::class],
    'IP address' => ['http://127.0.0.1', [], InvalidArgumentException::class],
    'other scheme' => ['ftp://analytics.example.test', [], InvalidArgumentException::class],
]);
