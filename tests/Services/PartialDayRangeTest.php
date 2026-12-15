<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\Today;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;

// Today's comparison range ends at the same time yesterday. Providers that take whole dates must not widen it to
// the whole of yesterday.
function partialDayPirsch(array $responses, array &$history): Pirsch
{
    $source = new Pirsch(['domainId' => 'fixture']);
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];
    ProviderHttp::mock($source, $responses, $history);

    return $source;
}

it('limits Pirsch to the time of day for part of a single day', function() {
    $history = [];
    $source = partialDayPirsch([['visitors' => 40]], $history);
    $range = ['start' => new DateTime('2026-09-13 00:00:00'), 'end' => new DateTime('2026-09-13 10:25:31')];
    $data = Today::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Today::class, 'metric' => 'visitors'])));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($data)->toBe(['total' => 40])
        ->and($query)->toMatchArray(['from' => '2026-09-13', 'to' => '2026-09-13', 'from_time' => '00:00', 'to_time' => '10:25']);
});

it('keeps whole-day Pirsch ranges as dates only', function(string $period, array $range) {
    $history = [];
    $source = partialDayPirsch([['visitors' => 40]], $history);
    $period::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => $period, 'metric' => 'visitors'])));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($query)->not->toHaveKey('from_time')->and($query)->not->toHaveKey('to_time');
})->with([
    'yesterday' => [Yesterday::class, ['start' => new DateTime('2026-09-13 00:00:00'), 'end' => new DateTime('2026-09-13 23:59:59')]],
    'a date-only end' => [Yesterday::class, ['start' => new DateTime('2026-09-13 00:00:00'), 'end' => new DateTime('2026-09-13 00:00:00')]],
    'last 7 days' => [Last7Days::class, ['start' => new DateTime('2026-09-07 00:00:00'), 'end' => new DateTime('2026-09-13 10:25:31')]],
]);

it('drops Mixpanel hourly buckets after the end of a range that ended on an earlier day', function() {
    $series = [];
    $values = [];

    for ($hour = 0; $hour < 24; $hour++) {
        $key = sprintf('2026-09-13 %02d:00:00', $hour);
        $series[] = $key;
        $values[$key] = 100;
    }

    $source = new MixPanel();
    $history = [];
    ProviderHttp::mock($source, [['data' => ['series' => $series, 'values' => ['Purchase' => $values]]]], $history);
    $range = ['start' => new DateTime('2026-09-13 00:00:00'), 'end' => new DateTime('2026-09-13 04:25:31')];
    $data = Today::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Today::class, 'metric' => 'Purchase'])));

    expect(array_keys($data))->toBe(['2026-09-13 00:00:00', '2026-09-13 01:00:00', '2026-09-13 02:00:00', '2026-09-13 03:00:00', '2026-09-13 04:00:00'])
        ->and(array_sum($data))->toBe(500);
});

it('keeps every Mixpanel hourly bucket when a custom period ends on a plain date', function() {
    $series = array_map(fn(int $hour) => sprintf('2026-09-13 %02d:00:00', $hour), range(0, 23));
    $source = new MixPanel();
    $history = [];
    ProviderHttp::mock($source, [['data' => ['series' => $series, 'values' => ['Purchase' => array_fill_keys($series, 10)]]]], $history);
    $range = ['start' => new DateTime('2026-09-13 00:00:00'), 'end' => new DateTime('2026-09-13 00:00:00')];
    $data = Yesterday::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Yesterday::class, 'metric' => 'Purchase'])));

    expect(array_sum($data))->toBe(240);
});

it('keeps every Mixpanel hourly bucket for the current day', function() {
    // Mixpanel labels hours in the project's time zone, which may be ahead of Craft's, so today's total isn't trimmed.
    $today = (new DateTime())->format('Y-m-d');
    $series = [];
    $values = [];

    for ($hour = 0; $hour < 24; $hour++) {
        $key = sprintf('%s %02d:00:00', $today, $hour);
        $series[] = $key;
        $values[$key] = $hour <= 14 ? 100 : 0;
    }

    $source = new MixPanel();
    $history = [];
    ProviderHttp::mock($source, [['data' => ['series' => $series, 'values' => ['Purchase' => $values]]]], $history);
    $range = ['start' => new DateTime('today 00:00:00'), 'end' => new DateTime('today 00:00:01')];
    $data = Today::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Today::class, 'metric' => 'Purchase'])));

    expect(count($data))->toBe(24)->and(array_sum($data))->toBe(1500);
});

it('keeps every Mixpanel daily bucket in the range', function() {
    $source = new MixPanel();
    $history = [];
    ProviderHttp::mock($source, [['data' => [
        'series' => ['2026-09-12', '2026-09-13'],
        'values' => ['Purchase' => ['2026-09-12' => 5, '2026-09-13' => 7]],
    ]]], $history);
    $range = ['start' => new DateTime('2026-09-07 00:00:00'), 'end' => new DateTime('2026-09-13 10:25:31')];
    $data = Last7Days::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last7Days::class, 'metric' => 'Purchase'])));

    expect($data)->toBe(['2026-09-12' => 5, '2026-09-13' => 7]);
});
