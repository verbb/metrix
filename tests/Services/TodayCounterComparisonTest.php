<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\Source;
use verbb\metrix\periods\Today;
use verbb\metrix\periods\WeekToDate;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\widgets\Counter;

// Today compares with yesterday up to the same time. Providers that only take whole dates would compare with all of
// yesterday, so their Today counters show no change instead.
beforeEach(function() {
    $this->todayCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->todayCacheEnabled;
});

function todayComparisonGoogle(): GoogleAnalytics
{
    return new class extends GoogleAnalytics {
        public array $requests = [];
        public array $responses = [];

        public function getPropertyId(): ?string
        {
            return 'properties/1';
        }

        public function request(string $method = 'GET', string $uri = '', array $options = [])
        {
            $this->requests[] = $options['json'] ?? [];

            return ['rows' => [['metricValues' => [['value' => (string)array_shift($this->responses)]]]]];
        }
    };
}

// Returns the source, its metric and a callable that counts the requests it made.
function todayComparisonSource(string $provider, int $current, int $previous): array
{
    $history = [];

    switch ($provider) {
        case 'Google Analytics':
            $source = todayComparisonGoogle();
            $source->responses = [$current, $previous];

            return [$source, 'activeUsers', fn() => count($source->requests)];
        case 'Matomo':
            $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
            ProviderHttp::mock($source, [['nb_visits' => $current], ['nb_visits' => $previous]], $history);

            return [$source, 'nb_visits', function() use (&$history) {
                return count($history);
            }];
        case 'Simple Analytics':
            $source = new SimpleAnalytics(['hostname' => 'fixture.invalid']);
            ProviderHttp::mock($source, [['ok' => true, 'pageviews' => $current], ['ok' => true, 'pageviews' => $previous]], $history);

            return [$source, 'pageviews', function() use (&$history) {
                return count($history);
            }];
        case 'Pirsch':
            $source = new Pirsch(['domainId' => 'fixture']);
            $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];
            ProviderHttp::mock($source, [['visitors' => $current], ['visitors' => $previous]], $history);

            return [$source, 'visitors', function() use (&$history) {
                return count($history);
            }];
        default:
            // One hourly bucket at the start of each day, which is inside both Today and its comparison range.
            $source = new MixPanel(['projectId' => '1']);
            $today = (new DateTime('today'))->format('Y-m-d H:00:00');
            $yesterday = (new DateTime('yesterday'))->format('Y-m-d H:00:00');
            ProviderHttp::mock($source, [
                ['data' => ['series' => [$today], 'values' => ['Purchase' => [$today => $current]]]],
                ['data' => ['series' => [$yesterday], 'values' => ['Purchase' => [$yesterday => $previous]]]],
            ], $history);

            return [$source, 'Purchase', function() use (&$history) {
                return count($history);
            }];
    }
}

function todayComparisonCounter(Source $source, string $period, string $metric): array
{
    $source->handle = 'today-' . bin2hex(random_bytes(8));
    $widget = new Counter(['period' => $period, 'inheritPeriod' => false, 'metric' => $metric]);
    $widget->setSource($source);

    return $widget->getWidgetData();
}

it('shows no change on Today counters for providers that only take whole dates', function(string $provider) {
    [$source, $metric, $requests] = todayComparisonSource($provider, 40, 200);
    $data = todayComparisonCounter($source, Today::class, $metric);

    expect($data['rows'])->toBe([[40, null]])
        ->and($data['cols'][1]['label'])->toBe('from yesterday')
        ->and($requests())->toBe(1);
})->with(['Google Analytics', 'Matomo', 'Simple Analytics']);

it('keeps the Today comparison for providers that limit yesterday to the same time', function(string $provider) {
    [$source, $metric, $requests] = todayComparisonSource($provider, 40, 20);
    $data = todayComparisonCounter($source, Today::class, $metric);

    expect($data['rows'])->toBe([[40, 100.0]])
        ->and($requests())->toBe(2);
})->with(['Pirsch', 'Mixpanel']);

it('keeps the comparison for to-date periods on providers that only take whole dates', function(string $provider) {
    [$source, $metric, $requests] = todayComparisonSource($provider, 40, 20);
    $data = todayComparisonCounter($source, WeekToDate::class, $metric);

    expect($data['rows'])->toBe([[40, 100.0]])
        ->and($requests())->toBe(2);
})->with(['Google Analytics', 'Matomo', 'Simple Analytics']);
