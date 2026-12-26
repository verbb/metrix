<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\Today;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\widgets\Bar;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;

function pirschHourlyDurationSource(array $responses, array &$history): Pirsch
{
    $source = new Pirsch(['domainId' => 'fixture']);
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];
    ProviderHttp::mock($source, $responses, $history);

    return $source;
}

it('refuses hourly Pirsch duration charts instead of plotting every hour as zero', function(string $widget, string $period) {
    $history = [];
    $source = pirschHourlyDurationSource([[['day' => '2026-09-14T00:00:00Z', 'average_time_spent_seconds' => 42.5]]], $history);

    expect(fn() => $source->fetchData(new WidgetData(['widget' => new $widget(), 'period' => $period, 'metric' => 'avg_duration'])))
        ->toThrow(Exception::class, 'Pirsch doesn’t report average visit duration by hour.');
    expect($history)->toBe([]);
})->with([[Line::class, Today::class], [Bar::class, Yesterday::class]]);

it('still charts Pirsch durations by day and counts them for a single day', function() {
    $history = [];
    $durations = [['day' => '2026-09-14T00:00:00Z', 'average_time_spent_seconds' => 42.5]];
    $visitors = [['day' => '2026-09-14T00:00:00Z', 'sessions' => 10, 'bounces' => 2]];
    $source = pirschHourlyDurationSource([$durations, $durations, $visitors], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last7Days::class, 'metric' => 'avg_duration'])))->toBe(['2026-09-14' => 42.5])
        ->and($source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Yesterday::class, 'metric' => 'avg_duration'])))->toBe(['total' => 43.0]);
});
