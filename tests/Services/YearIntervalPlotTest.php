<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetData;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\PlotData;

class YearIntervalPlotPeriod extends Period
{
    public static function displayName(): string
    {
        return 'Last Two Years';
    }

    public static function previousDisplayName(): string
    {
        return '';
    }

    public static function getDateRange(): array
    {
        return ['start' => new DateTime('2024-01-01 00:00:00'), 'end' => new DateTime('2025-12-31 23:59:59')];
    }

    public static function getPreviousDateRange(): array
    {
        return [];
    }

    public static function getIntervalDimension(): string
    {
        return static::INTERVAL_YEAR;
    }

    public static function generatePlotDimensions(WidgetData $widgetData, array $rawData): array
    {
        return ['2024-01-01', '2025-01-01'];
    }

    public static function getChartMetadata(): array
    {
        return ['xAxisLabelFormat' => 'datePeriodYearShort', 'tooltipFormat' => 'datePeriodYearLong'];
    }
}

// Answers like the provider does, with one bucket per requested unit. 2024 has 100 visitors each month
// (1,200 for the year) and 2025 has 1 to 12 (78 for the year).
function yearIntervalBuckets(string $unit): array
{
    if ($unit === 'year') {
        return [['2024-01-01', 1200], ['2025-01-01', 78]];
    }

    $rows = [];

    foreach ([2024, 2025] as $year) {
        for ($month = 1; $month <= 12; $month++) {
            $rows[] = [sprintf('%d-%02d-01', $year, $month), $year === 2024 ? 100 : $month];
        }
    }

    return $rows;
}

function yearIntervalMock(CredentialsSource $source, string $unitParam, callable $body): void
{
    $handler = HandlerStack::create(new MockHandler([
        function(RequestInterface $request) use ($unitParam, $body) {
            parse_str($request->getUri()->getQuery(), $query);

            return new Response(200, ['Content-Type' => 'application/json'], json_encode($body(yearIntervalBuckets($query[$unitParam] ?? ''), $query[$unitParam] ?? '')));
        },
    ]));
    ProviderUrl::setResolver(static fn() => ['93.184.216.34']);

    try {
        $config = $source->getClient()->getConfig();
    } finally {
        ProviderUrl::setResolver(null);
    }

    $config['handler'] = $handler;
    (new ReflectionProperty(CredentialsSource::class, '_client'))->setValue($source, new Client($config));
}

function yearIntervalRows(CredentialsSource $source): array
{
    $widgetData = new PlotData(['widget' => new Line(), 'period' => YearIntervalPlotPeriod::class, 'metric' => 'visitors', 'source' => $source]);
    $format = new ReflectionMethod($widgetData, 'formatData');

    return $format->invoke($widgetData, $source->fetchData($widgetData))['rows'];
}

it('plots each year as a whole for a yearly custom period', function(callable $makeSource, string $unitParam, callable $body) {
    $source = $makeSource();
    yearIntervalMock($source, $unitParam, $body);

    expect(yearIntervalRows($source))->toBe([['2024-01-01', 1200], ['2025-01-01', 78]]);
})->with([
    'Umami' => [
        fn() => new Umami(['apiKey' => 'fixture', 'websiteId' => 'test']),
        'unit',
        fn(array $rows) => ['sessions' => array_map(fn($row) => ['x' => $row[0] . ' 00:00:00', 'y' => $row[1]], $rows)],
    ],
    'Pirsch' => [
        function() {
            $source = new Pirsch(['domainId' => 'fixture']);
            $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];

            return $source;
        },
        'scale',
        fn(array $rows, string $unit) => array_map(fn($row) => [$unit => $row[0] . 'T00:00:00Z', 'visitors' => $row[1]], $rows),
    ],
    'Simple Analytics' => [
        fn() => new SimpleAnalytics(['hostname' => 'fixture.invalid']),
        'interval',
        fn(array $rows) => ['ok' => true, 'histogram' => array_map(fn($row) => ['date' => $row[0], 'visitors' => $row[1]], $rows)],
    ],
]);
