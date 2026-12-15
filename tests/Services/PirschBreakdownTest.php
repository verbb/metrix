<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\widgets\Pie;
use verbb\metrix\widgets\Table;

// Rows use the fields each Pirsch API v1 statistics endpoint returns.
function pirschBreakdownFixture(array $responses, array &$history): Pirsch
{
    $source = new Pirsch(['domainId' => 'fixture']);
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];
    ProviderHttp::mock($source, $responses, $history);

    return $source;
}

it('reads Pirsch entry page views from the entries field', function() {
    $history = [];
    $source = pirschBreakdownFixture([[
        ['path' => '/', 'title' => '', 'visitors' => 120, 'sessions' => 130, 'entries' => 125, 'entry_rate' => 0.6, 'average_time_spent_seconds' => 40],
        ['path' => '/blog', 'title' => '', 'visitors' => 60, 'sessions' => 61, 'entries' => 58, 'entry_rate' => 0.3, 'average_time_spent_seconds' => 20],
    ]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'views', 'dimension' => 'entry_page', 'limit' => 10]));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($data)->toBe(['/' => 125, '/blog' => 58])
        ->and($history[0]['request']->getUri()->getPath())->toBe('/api/v1/statistics/page/entry')
        ->and($query['sort'])->toBe('entries');
});

it('keeps the Pirsch breakdown fields each endpoint returns', function(string $metric, string $dimension, array $row, string $sort, int|float $expected) {
    $history = [];
    $source = pirschBreakdownFixture([[$row]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => $metric, 'dimension' => $dimension, 'limit' => 10]));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect(array_values($data))->toBe([$expected])->and($query['sort'])->toBe($sort);
})->with([
    'entry page sessions' => ['sessions', 'entry_page', ['path' => '/', 'visitors' => 120, 'sessions' => 130, 'entries' => 125, 'average_time_spent_seconds' => 40], 'sessions', 130],
    'entry page time spent' => ['avg_duration', 'entry_page', ['path' => '/', 'visitors' => 120, 'sessions' => 130, 'entries' => 125, 'average_time_spent_seconds' => 40], 'average_time_spent_seconds', 40],
    'referrer bounce rate' => ['bounce_rate', 'referrer', ['referrer' => 'https://google.com', 'referrer_name' => 'Google', 'visitors' => 50, 'sessions' => 55, 'bounces' => 10, 'bounce_rate' => 0.2], 'bounce_rate', 20.0],
    'country visitors' => ['visitors', 'country', ['country_code' => 'au', 'visitors' => 70, 'relative_visitors' => 0.7], 'visitors', 70],
]);

it('rejects Pirsch metric and dimension pairs the endpoint does not report', function(string $widget, string $metric, string $dimension, string $message) {
    $history = [];
    $source = pirschBreakdownFixture([[['country_code' => 'au', 'visitors' => 70, 'relative_visitors' => 0.7]]], $history);

    expect(fn() => $source->fetchData(new WidgetData(['widget' => new $widget(), 'period' => Last7Days::class, 'metric' => $metric, 'dimension' => $dimension, 'limit' => 10])))
        ->toThrow(Exception::class, $message);
    expect($history)->toBe([]);
})->with([
    'entry page bounce rate' => [Table::class, 'bounce_rate', 'entry_page', 'Pirsch doesn’t report Bounce Rate by Entry Page. Choose one of these metrics instead: Unique Visitors, Page Views, Sessions, Average Time Spent.'],
    'referrer page views' => [Table::class, 'views', 'referrer', 'Pirsch doesn’t report Page Views by Referrer. Choose one of these metrics instead: Unique Visitors, Sessions, Bounce Rate.'],
    'referrer time spent' => [Table::class, 'avg_duration', 'referrer', 'Pirsch doesn’t report Average Time Spent by Referrer.'],
    'country page views' => [Table::class, 'views', 'country', 'Pirsch doesn’t report Page Views by Country. Choose one of these metrics instead: Unique Visitors.'],
    'browser sessions' => [Pie::class, 'sessions', 'browser', 'Pirsch doesn’t report Sessions by Browser.'],
    'os bounce rate' => [Table::class, 'bounce_rate', 'os', 'Pirsch doesn’t report Bounce Rate by Operating System.'],
    'language time spent' => [Table::class, 'avg_duration', 'language', 'Pirsch doesn’t report Average Time Spent by Language.'],
]);
