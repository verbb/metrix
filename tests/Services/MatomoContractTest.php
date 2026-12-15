<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\AllTime;
use verbb\metrix\periods\Last12Months;
use verbb\metrix\sources\Matomo;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Table;

it('requests Matomo aggregate counters for the whole range', function(string $metric, string $method) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [[$metric => $metric === 'bounce_rate' ? 0.255 : 25.5]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => $metric]));
    parse_str((string)$history[0]['request']->getBody(), $query);

    expect($query['period'])->toBe('range')->and($query['method'])->toBe($method)->and($data)->toBe(['total' => 25.5]);
})->with([['bounce_rate', 'VisitsSummary.get'], ['nb_pageviews', 'Actions.get']]);

it('rejects Matomo logical API errors returned with HTTP success', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['result' => 'error', 'message' => 'Invalid authentication token']], $history);

    expect(fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => 'nb_visits'])))
        ->toThrow(Exception::class);
});

it('converts Matomo percentage strings to numeric counter values', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['bounce_rate' => '25.5%']], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => 'bounce_rate']));

    expect($data)->toBe(['total' => 25.5]);
});

it('normalizes Matomo monthly report keys for charts', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['2026-08' => ['nb_visits' => 12]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last12Months::class, 'metric' => 'nb_visits']));

    expect($data)->toBe(['2026-08-01' => 12]);
});

it('uses the configured Matomo site start for All Time reports', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [['idsite' => 1, 'ts_created' => '2020-02-03 00:00:00'], ['nb_visits' => 12]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => AllTime::class, 'metric' => 'nb_visits']));
    parse_str((string)$history[1]['request']->getBody(), $query);

    expect($data)->toBe(['total' => 12])->and($query['date'])->toBe('2020-02-03,' . date('Y-m-d'));
});

it('requests unformatted Matomo dimension metrics', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [[['label' => 'AU', 'avg_time_on_site' => 42.5]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'avg_time_on_site', 'dimension' => 'country']));
    parse_str((string)$history[0]['request']->getBody(), $query);

    expect($data)->toBe(['AU' => 42.5])->and($query['format_metrics'] ?? null)->toBe('0');
});

it('lists Matomo sites accessible to a token with view permissions', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [[['name' => 'Example', 'idsite' => 1]]], $history);
    $options = $source->fetchSourceSettings('siteId');
    parse_str((string)$history[0]['request']->getBody(), $query);

    expect($query['method'])->toBe('SitesManager.getSitesWithAtLeastViewAccess')->and($options)->toBe([['label' => 'Example', 'value' => 1]]);
});

it('reports a missing Matomo column with a message that fits the report instead of zero', function(string $widgetClass, array $settings, array $response, string $message) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [$response], $history);
    $widgetData = new WidgetData(['widget' => new $widgetClass(), 'period' => Last7Days::class] + $settings);

    expect(fn() => $source->fetchData($widgetData))->toThrow(\yii\base\UserException::class, $message);
})->with([
    'unique visitors counter' => [
        Counter::class,
        ['metric' => 'nb_uniq_visitors'],
        ['nb_visits' => 120, 'bounce_rate' => 0.4167, 'avg_time_on_site' => 60],
        'Matomo didn’t return Unique Visitors for this date range. Matomo only processes Unique Visitors for some periods, such as days and weeks, unless it’s configured otherwise.',
    ],
    'unique visitors by country' => [
        Table::class,
        ['metric' => 'nb_uniq_visitors', 'dimension' => 'country'],
        [['label' => 'Australia', 'nb_visits' => 80], ['label' => 'Germany', 'nb_visits' => 40]],
        'Matomo only reports Unique Visitors by Country for single days, so they can’t be shown for this date range. Use Total Visits instead.',
    ],
    'pageviews by browser' => [
        Table::class,
        ['metric' => 'nb_pageviews', 'dimension' => 'browser'],
        [['label' => 'Firefox', 'nb_visits' => 80], ['label' => 'Safari', 'nb_visits' => 40]],
        'Matomo didn’t return “Pageviews” for this report.',
    ],
]);

it('still reads Matomo breakdown columns that dimension reports include', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [[['label' => 'Australia', 'nb_visits' => 80, 'bounce_rate' => 0.375], ['label' => 'Germany', 'nb_visits' => 40, 'bounce_rate' => 0.5]]], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'bounce_rate', 'dimension' => 'country'])))
        ->toBe(['Australia' => 37.5, 'Germany' => 50.0]);
});

it('still reads Matomo periods without traffic as empty data', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [['2026-09-13' => [], '2026-09-14' => ['nb_uniq_visitors' => 4]], []], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last7Days::class, 'metric' => 'nb_uniq_visitors'])))->toBe(['2026-09-14' => 4])
        ->and($source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => 'nb_uniq_visitors'])))->toBe([]);
});
