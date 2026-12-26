<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\periods\Last12Months;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Line;

function umamiLongPeriodData(string $period, string $start, string $end, array $dates): array
{
    $source = new Umami(['apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['pageviews' => array_map(fn($date) => ['x' => $date, 'y' => 100], $dates)]], $history);
    $range = ['start' => new DateTime($start . ' 00:00:00'), 'end' => new DateTime($end . ' 23:59:59')];

    return $period::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => $period, 'metric' => 'pageviews'])));
}

it('refuses a daily chart when Umami answers with monthly or yearly totals', function(string $start, array $dates) {
    expect(fn() => umamiLongPeriodData(Last30Days::class, $start, '2025-12-31', $dates))
        ->toThrow(Exception::class, 'Umami can’t chart a period this long by day.');
})->with([
    'monthly, up to 3.3.1' => ['2025-01-01', ['2025-01-01 00:00:00', '2025-02-01 00:00:00']],
    'monthly, from 3.4.0' => ['2025-01-01', ['2025-01-01T00:00:00Z', '2025-02-01T00:00:00Z']],
    'yearly' => ['2023-01-01', ['2023-01-01 00:00:00', '2024-01-01 00:00:00']],
]);

it('charts Umami’s daily figures, monthly periods and long periods with no traffic', function(string $period, string $start, string $end, array $dates) {
    expect(umamiLongPeriodData($period, $start, $end, $dates))->toBe(array_fill_keys(array_map(fn($date) => substr($date, 0, 10), $dates), 100));
})->with([
    'over six months, by day' => [Last30Days::class, '2025-01-01', '2025-07-20', ['2025-01-01 00:00:00', '2025-01-02 00:00:00', '2025-02-01 00:00:00']],
    'one month, with traffic only on the 1st' => [Last30Days::class, '2025-01-10', '2025-02-08', ['2025-02-01 00:00:00']],
    'a year by month' => [Last12Months::class, '2025-01-01', '2025-12-31', ['2025-01-01 00:00:00', '2025-02-01 00:00:00']],
    'a year without traffic' => [Last30Days::class, '2025-01-01', '2025-12-31', []],
]);

/** Umami's labels for one page view an hour, by hour or as a total for each day. */
function umamiLongPeriodPoints(string $start, string $end, string $labelFormat): array
{
    $points = [];

    foreach (new DatePeriod(new DateTime($start), new DateInterval('PT1H'), new DateTime($end)) as $time) {
        $label = $time->format($labelFormat);
        $points[$label] = ($points[$label] ?? 0) + 1;
    }

    return array_map(fn($x, $y) => ['x' => $x, 'y' => $y], array_keys($points), $points);
}

/** An hourly period over any range, as the custom period docs describe. */
function umamiLongHourlyData(string $start, string $end, string $labelFormat): array
{
    $source = new Umami(['apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['pageviews' => umamiLongPeriodPoints($start, $end, $labelFormat)]], $history);

    return Yesterday::withDateRange(['start' => new DateTime($start), 'end' => new DateTime($end)], fn() => $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Yesterday::class, 'metric' => 'pageviews'])));
}

// Umami 3.0.0 charts up to 48 hours by hour, and 3.5.1 up to 30 full days. Past that they send a total for each day.
it('refuses an hourly chart when Umami answers with daily totals', function(string $start, string $end, string $labelFormat) {
    expect(fn() => umamiLongHourlyData($start, $end, $labelFormat))->toThrow(Exception::class, 'Umami can’t chart a period this long by hour.');
})->with([
    '72 hours on 3.0.0' => ['2026-09-01 00:00:00', '2026-09-03 23:59:59', 'Y-m-d 00:00:00'],
    '35 days on 3.5.1' => ['2026-08-01 00:00:00', '2026-09-04 23:59:59', 'Y-m-d\T00:00:00\Z'],
]);

it('charts the hours Umami does report', function(string $end, string $labelFormat, int $hours) {
    // The labels from 3.4.0 are in UTC form, so use UTC to keep the time zone out of this.
    $timeZone = Craft::$app->getTimeZone();
    Craft::$app->setTimeZone('UTC');

    try {
        $data = umamiLongHourlyData('2026-09-01 00:00:00', $end, $labelFormat);
    } finally {
        Craft::$app->setTimeZone($timeZone);
    }

    expect($data)->toHaveCount($hours)->and(array_unique(array_values($data)))->toBe([1]);
})->with([
    '48 hours on 3.0.0' => ['2026-09-02 23:59:59', 'Y-m-d H:00:00', 48],
    '72 hours on 3.5.1' => ['2026-09-03 23:59:59', 'Y-m-d\TH:00:00\Z', 72],
]);

it('leaves an hourly chart of 48 hours alone when the only traffic is at midnight', function() {
    $source = new Umami(['apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['pageviews' => [['x' => '2026-09-02 00:00:00', 'y' => 3]]]], $history);
    $range = ['start' => new DateTime('2026-09-01 00:00:00'), 'end' => new DateTime('2026-09-03 00:59:59')];

    expect(Yesterday::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Yesterday::class, 'metric' => 'pageviews']))))->toBe(['2026-09-02 00:00:00' => 3]);
});
