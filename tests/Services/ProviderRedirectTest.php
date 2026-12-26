<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Realtime;

// Metrix doesn't follow provider redirects, so one fails the request. It doesn't count as a working connection or as
// zero traffic.

beforeEach(function() {
    $this->redirectCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->redirectCacheEnabled;
});

// Every request gets the same answer. An empty queue throws instead of using the network.
function mockRedirectingSource(CredentialsSource $source, Response|array $answer): CredentialsSource
{
    $source->name = 'Marketing site';
    $source->handle = 'redirect-' . bin2hex(random_bytes(8));
    $history = [];
    ProviderHttp::mock($source, array_fill(0, 5, $answer), $history);

    return $source;
}

// What Caddy's automatic HTTPS sends for a plain HTTP request.
function providerRedirect(string $body = ''): Response
{
    return new Response(308, ['Location' => 'https://fixture.invalid/'], $body);
}

function redirectedPlausible(): Plausible
{
    return new Plausible(['baseUrl' => 'http://fixture.invalid', 'apiKey' => 'fixture', 'siteId' => 'example.test']);
}

it('does not report a source that redirects as connected', function(callable $makeSource) {
    $source = mockRedirectingSource($makeSource(), providerRedirect());
    $connected = false;

    // A failed check can either return false or throw with the reason.
    try {
        $connected = $source->checkConnection(false);
    } catch (Exception) {
    }

    expect($connected)->toBeFalse()
        ->and($source->isConnected())->toBeFalse();
})->with([
    'Plausible' => [fn() => redirectedPlausible()],
    'GoatCounter' => [fn() => new GoatCounter(['siteUrl' => 'http://fixture.invalid', 'apiKey' => 'fixture'])],
    'Matomo' => [fn() => new Matomo(['apiUrl' => 'http://fixture.invalid', 'apiToken' => 'fixture', 'siteId' => '1'])],
    'Umami' => [fn() => new Umami(['baseUrl' => 'http://fixture.invalid', 'apiKey' => 'fixture', 'websiteId' => 'test'])],
]);

it('shows an error instead of zero traffic when the provider redirects', function(string $type, array $config) {
    $widget = new $type($config);
    $widget->setSource(mockRedirectingSource(redirectedPlausible(), providerRedirect()));
    $rows = null;
    $failure = null;

    try {
        $rows = $widget->getWidgetData()['rows'];
    } catch (Throwable $e) {
        $failure = $e;
    }

    expect($rows)->toBeNull()
        ->and($failure)->toBeInstanceOf(Exception::class);
})->with([
    'counter' => [Counter::class, ['canonicalMetric' => 'visitors', 'period' => Last7Days::class]],
    'realtime' => [Realtime::class, []],
]);

it('says where the provider redirects without following it', function(Response $redirect, string $expected) {
    $source = new Plausible(['name' => 'Marketing site', 'handle' => 'redirected', 'baseUrl' => 'http://fixture.invalid', 'apiKey' => 'fixture', 'siteId' => 'example.test']);
    $history = [];
    ProviderHttp::mock($source, [$redirect, $redirect], $history);
    $failure = null;

    try {
        $source->request('GET', 'api/v2/query');
    } catch (Throwable $e) {
        $failure = $e;
    }

    expect($failure?->getMessage())->toBe($expected)
        ->and($history)->toHaveCount(1);
})->with([
    'an empty redirect' => [providerRedirect(), 'The provider redirected this request to https://fixture.invalid/, and Metrix doesn’t follow redirects. Check the URL in the source’s settings.'],
    'a redirect with a page' => [providerRedirect('<html><head><title>308 Permanent Redirect</title></head></html>'), 'The provider redirected this request to https://fixture.invalid/, and Metrix doesn’t follow redirects. Check the URL in the source’s settings.'],
    'a redirect that repeats the query' => [new Response(301, ['Location' => 'https://fixture.invalid/api?token_auth=fixture#top']), 'The provider redirected this request to https://fixture.invalid/api, and Metrix doesn’t follow redirects. Check the URL in the source’s settings.'],
    'a redirect with no address' => [new Response(302), 'The provider redirected this request, and Metrix doesn’t follow redirects. Check the URL in the source’s settings.'],
]);

it('leaves out the URL advice for a provider with a fixed address', function() {
    $source = new Fathom(['name' => 'Marketing site', 'handle' => 'redirectedFathom', 'apiKey' => 'fixture', 'siteId' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [providerRedirect()], $history);

    $message = '';

    try {
        $source->request('GET', 'sites');
    } catch (Exception $e) {
        $message = $e->getMessage();
    }

    expect($message)->toBe('The provider redirected this request to https://fixture.invalid/, and Metrix doesn’t follow redirects.');
});

it('connects to a provider that answers and shows its traffic', function() {
    $source = mockRedirectingSource(redirectedPlausible(), ['results' => [['metrics' => [12], 'dimensions' => []]]]);
    $widget = new Counter(['canonicalMetric' => 'visitors', 'period' => Last7Days::class]);
    $widget->setSource($source);

    expect($source->checkConnection(false))->toBeTrue()
        ->and($source->isConnected())->toBeTrue()
        ->and($widget->getWidgetData()['rows'][0][0])->toBe(12);
});
