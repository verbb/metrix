<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Pie;
use verbb\metrix\widgets\Table;

function umamiBreakdown(string $metric, string $dimension, array $rows, string $widget = Table::class): array
{
    $source = new Umami(['apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [$rows], $history);

    return $source->fetchData(new WidgetData(['widget' => new $widget(), 'period' => Last7Days::class, 'dimension' => $dimension, 'metric' => $metric]));
}

it('explains Umami metrics it doesn’t report by page, entry page or referrer', function(string $widget, string $metric, string $dimension, string $message) {
    $rows = [
        ['name' => 'first', 'pageviews' => 900, 'visitors' => 400, 'visits' => 500, 'bounces' => 0, 'totaltime' => 0],
        ['name' => 'second', 'pageviews' => 300, 'visitors' => 200, 'visits' => 220, 'bounces' => 0, 'totaltime' => 0],
    ];

    expect(fn() => umamiBreakdown($metric, $dimension, $rows, $widget))->toThrow(Exception::class, $message);
})->with([
    [Table::class, 'bounce_rate', 'path', 'Umami doesn’t report Bounce Rate by Page. Choose one of these metrics instead: Unique Visitors, Page Views, Visits.'],
    [Pie::class, 'avg_duration', 'entry', 'Umami doesn’t report Average Visit Duration by Entry Page.'],
    [Table::class, 'bounces', 'referrer', 'Umami doesn’t report Bounces by Referrer.'],
]);

it('keeps the figures Umami 3.0.0 reports by page', function(string $metric, array $expected) {
    // The second page has no bounces or time of its own, which is a real 0 beside the first.
    expect(umamiBreakdown($metric, 'path', [
        ['name' => '/', 'visits' => 8, 'bounces' => 2, 'totaltime' => 128],
        ['name' => '/pricing', 'visits' => 1, 'bounces' => 0, 'totaltime' => 0],
    ]))->toBe($expected);
})->with([
    ['bounce_rate', ['/' => 25.0, '/pricing' => 0.0]],
    ['avg_duration', ['/' => 16.0, '/pricing' => 0.0]],
    ['bounces', ['/' => 2.0, '/pricing' => 0.0]],
]);

it('keeps real zeros, other metrics and empty Umami breakdowns', function(string $metric, string $dimension, array $rows, array $expected) {
    expect(umamiBreakdown($metric, $dimension, $rows))->toBe($expected);
})->with([
    'every visit bounced' => ['avg_duration', 'path', [['name' => '/', 'visits' => 3, 'bounces' => 3, 'totaltime' => 0]], ['/' => 0.0]],
    'no visit bounced' => ['bounce_rate', 'path', [['name' => '/', 'visits' => 3, 'bounces' => 0, 'totaltime' => 90]], ['/' => 0.0]],
    'a calculated dimension' => ['bounce_rate', 'country', [['name' => 'AU', 'visits' => 3, 'bounces' => 0, 'totaltime' => 0]], ['AU' => 0.0]],
    'visits by page' => ['visits', 'path', [['name' => '/', 'visits' => 3, 'bounces' => 0, 'totaltime' => 0]], ['/' => 3.0]],
    'no rows' => ['bounce_rate', 'path', [], []],
]);
