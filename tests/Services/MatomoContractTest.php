<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\AllTime;
use verbb\metrix\periods\Last12Months;
use verbb\metrix\periods\Today;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\sources\Matomo;
use verbb\metrix\widgets\Bar;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\data\PlotData;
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

it('asks Matomo for unique visitors by day, week or month when the range is exactly one', function(string $start, string $end, string $period, string $date) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [['nb_visits' => 120, 'nb_uniq_visitors' => 95]], $history);
    $range = ['start' => new DateTime($start), 'end' => new DateTime($end)];
    $data = Last7Days::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => 'nb_uniq_visitors'])));
    parse_str((string)$history[0]['request']->getBody(), $query);

    expect($query['period'])->toBe($period)->and($query['date'])->toBe($date)->and($data)->toBe(['total' => 95]);
})->with([
    'day' => ['2026-09-16 00:00:00', '2026-09-16 14:30:00', 'day', '2026-09-16'],
    'week' => ['2026-09-14 00:00:00', '2026-09-20 23:59:59', 'week', '2026-09-14'],
    'month' => ['2026-02-01 00:00:00', '2026-02-28 23:59:59', 'month', '2026-02-01'],
    'seven days from a Tuesday' => ['2026-09-15 00:00:00', '2026-09-21 23:59:59', 'range', '2026-09-15,2026-09-21'],
    'part of a month' => ['2026-09-01 00:00:00', '2026-09-29 23:59:59', 'range', '2026-09-01,2026-09-29'],
]);

it('merges Matomo referrer type reports into one referrer breakdown', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    // Referrers.getReferrerType says which types had visits, then each type report is labelled by
    // referrer name, unlike Referrers.getAll, which lists search traffic by keyword ("Keyword not defined").
    ProviderHttp::mock($source, [
        [['label' => 'Search Engines', 'nb_visits' => 56, 'segment' => 'referrerType==search'], ['label' => 'Websites', 'nb_visits' => 29, 'segment' => 'referrerType==website'], ['label' => 'Social Networks', 'nb_visits' => 30, 'segment' => 'referrerType==social'], ['label' => 'Direct Entry', 'nb_visits' => 40, 'segment' => 'referrerType==direct'], ['label' => 'Campaigns', 'nb_visits' => 9, 'segment' => 'referrerType==campaign'], ['label' => 'AI Assistants', 'nb_visits' => 8, 'segment' => 'referrerType==ai']],
        [['label' => 'Google', 'nb_visits' => 50, 'bounce_rate' => 0.4], ['label' => 'Bing', 'nb_visits' => 6, 'bounce_rate' => 0.5]],
        [['label' => 'example.com', 'nb_visits' => 20, 'bounce_rate' => 0.5], ['label' => 'news.example', 'nb_visits' => 9, 'bounce_rate' => 1]],
        [['label' => 'Facebook', 'nb_visits' => 30, 'bounce_rate' => 0.2]],
        [['label' => 'example.com', 'nb_visits' => 5, 'bounce_rate' => 0], ['label' => 'spring_sale', 'nb_visits' => 4, 'bounce_rate' => 0.25]],
        [['label' => 'ChatGPT', 'nb_visits' => 8, 'bounce_rate' => 0.125]],
    ], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'nb_visits', 'dimension' => 'referrer', 'limit' => 4]));
    $queries = array_map(function($entry) {
        parse_str((string)$entry['request']->getBody(), $query);

        return $query;
    }, $history);
    $reportQueries = array_slice($queries, 1);

    expect(array_column($queries, 'method'))->toBe(['Referrers.getReferrerType', 'Referrers.getSearchEngines', 'Referrers.getWebsites', 'Referrers.getSocials', 'Referrers.getCampaigns', 'Referrers.getAIAssistants'])
        ->and($queries[0])->not->toHaveKey('filter_limit')
        ->and(array_unique(array_column($queries, 'period')))->toBe(['range'])
        ->and(array_unique(array_column($reportQueries, 'filter_limit')))->toBe(['4'])
        ->and(array_unique(array_column($reportQueries, 'filter_sort_column')))->toBe(['nb_visits'])
        ->and($data)->toBe(['Google' => 50, 'Facebook' => 30, 'example.com' => 25, 'news.example' => 9]);
});

it('only requests the Matomo referrer type reports that had visits', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    // Matomo before 5.5 has no AI assistant type, and a range from before an upgrade has no social or AI
    // assistant visits. getSocials and getAIAssistants would rebuild those from website rows that
    // getWebsites already lists, so they aren't asked.
    ProviderHttp::mock($source, [
        [['label' => 'Search Engines', 'nb_visits' => 50, 'segment' => 'referrerType==search'], ['label' => 'Websites', 'nb_visits' => 27, 'segment' => 'referrerType==website']],
        [['label' => 'Google', 'nb_visits' => 50]],
        [['label' => 'example.com', 'nb_visits' => 20], ['label' => 'chatgpt.com', 'nb_visits' => 7]],
    ], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'nb_visits', 'dimension' => 'referrer']));
    $methods = array_map(function($entry) {
        parse_str((string)$entry['request']->getBody(), $query);

        return $query['method'];
    }, $history);

    expect($methods)->toBe(['Referrers.getReferrerType', 'Referrers.getSearchEngines', 'Referrers.getWebsites'])
        ->and($data)->toBe(['Google' => 50, 'example.com' => 20, 'chatgpt.com' => 7]);
});

it('weights Matomo referrer rates by visits when two type reports share a name', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [
        [['label' => 'Search Engines', 'segment' => 'referrerType==search'], ['label' => 'Websites', 'segment' => 'referrerType==website'], ['label' => 'Campaigns', 'segment' => 'referrerType==campaign']],
        [['label' => 'Google', 'nb_visits' => 50, 'bounce_rate' => 0.4]],
        [['label' => 'example.com', 'nb_visits' => 20, 'bounce_rate' => 0.5]],
        [['label' => 'example.com', 'nb_visits' => 5, 'bounce_rate' => 0]],
    ], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'bounce_rate', 'dimension' => 'referrer'])))
        ->toBe(['Google' => 40.0, 'example.com' => 40.0]);
});

it('merges Matomo city rows with the same name', function(string $metric, array $expected) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [[
        ['label' => 'Mumbai, Mahārāshtra, India', 'nb_visits' => 60, 'bounce_rate' => 0.5, 'region' => 'MH'],
        ['label' => 'Hyderabad, Telangāna, India', 'nb_visits' => 50, 'bounce_rate' => 0.4, 'region' => 'TG'],
        ['label' => 'Hyderabad, Telangāna, India', 'nb_visits' => 30, 'bounce_rate' => 0.8, 'region' => 'TS'],
        ['label' => 'Hyderabad, Sindh, Pakistan', 'nb_visits' => 10, 'bounce_rate' => 0.2, 'region' => 'SD'],
    ]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => $metric, 'dimension' => 'city']));

    expect($data)->toBe($expected)->and($history)->toHaveCount(1);
})->with([
    'visits' => ['nb_visits', ['Mumbai, Mahārāshtra, India' => 60, 'Hyderabad, Telangāna, India' => 80, 'Hyderabad, Sindh, Pakistan' => 10]],
    'bounce rate' => ['bounce_rate', ['Mumbai, Mahārāshtra, India' => 50.0, 'Hyderabad, Telangāna, India' => 55.0, 'Hyderabad, Sindh, Pakistan' => 20.0]],
]);

it('fails Matomo referrer breakdowns when any referrer report fails', function(array $responses) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, $responses, $history);

    expect(fn() => $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'nb_visits', 'dimension' => 'referrer'])))
        ->toThrow(Exception::class);
    expect($history)->toHaveCount(count($responses));
})->with([
    'type report error' => [[['result' => 'error', 'message' => 'No access']]],
    'AI assistant report unavailable' => [[
        [['label' => 'Search Engines', 'segment' => 'referrerType==search'], ['label' => 'AI Assistants', 'segment' => 'referrerType==ai']],
        [['label' => 'Google', 'nb_visits' => 50]],
        new \GuzzleHttp\Psr7\Response(503, [], 'Service Unavailable'),
    ]],
]);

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

it('only counts the days in the range for part months in Matomo charts', function(string $metric, array $part, int|float|null $expected) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $source->handle = 'part-month';
    $history = [];
    $month = ['nb_visits' => 3100, 'nb_uniq_visitors' => 900, 'bounce_rate' => 0.4];
    ProviderHttp::mock($source, [['2026-01' => $month, '2026-02' => $month, '2026-03' => $month], $part], $history);
    $range = ['start' => new DateTime('2026-01-01 00:00:00'), 'end' => new DateTime('2026-03-05 23:59:59')];
    $widgetData = new PlotData(['widget' => new Line(), 'source' => $source, 'period' => AllTime::class, 'metric' => $metric]);
    $rows = AllTime::withDateRange($range, fn() => (new ReflectionMethod($widgetData, 'formatData'))->invoke($widgetData, $source->fetchData($widgetData))['rows']);
    $queries = array_map(function($entry) {
        parse_str((string)$entry['request']->getBody(), $query);

        return [$query['period'], $query['date']];
    }, $history);

    expect($queries)->toBe([['month', '2026-01-01,2026-03-05'], ['range', '2026-03-01,2026-03-05']])
        ->and(array_column($rows, 1, 0)['2026-03-01'])->toBe($expected);
})->with([
    'visits' => ['nb_visits', ['nb_visits' => 500, 'bounce_rate' => 0.255], 500],
    'a rate' => ['bounce_rate', ['nb_visits' => 500, 'bounce_rate' => 0.255], 25.5],
    'unique visitors, which a range leaves out' => ['nb_uniq_visitors', ['nb_visits' => 500, 'bounce_rate' => 0.255], null],
    'no traffic in those days' => ['nb_visits', [], 0],
]);

it('returns no rows for a Matomo monthly chart with no metric or traffic', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [[]], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last12Months::class, 'metric' => null])))->toBe([]);
});

it('charts Matomo unique visitors for a part month that is one day or week', function(string $end, string $period) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [['2026-06' => ['nb_uniq_visitors' => 900]], ['nb_visits' => 50, 'nb_uniq_visitors' => 40]], $history);
    $range = ['start' => new DateTime('2026-06-01 00:00:00'), 'end' => new DateTime($end)];
    $data = Last12Months::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last12Months::class, 'metric' => 'nb_uniq_visitors'])));
    parse_str((string)$history[1]['request']->getBody(), $query);

    expect($query['period'])->toBe($period)->and($query['date'])->toBe('2026-06-01')->and($data)->toBe(['2026-06-01' => 40]);
})->with([
    'day' => ['2026-06-01 23:59:59', 'day'],
    'week' => ['2026-06-07 23:59:59', 'week'],
]);

it('asks once for a Matomo chart of whole months or the current month', function(string $start, string $end) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [[(new DateTime($start))->format('Y-m') => ['nb_visits' => 12]]], $history);
    $range = ['start' => new DateTime($start), 'end' => new DateTime($end)];
    $data = Last12Months::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last12Months::class, 'metric' => 'nb_visits'])));

    expect($data)->toBe([(new DateTime($start))->format('Y-m-01') => 12])->and($history)->toHaveCount(1);
})->with([
    'whole months' => ['2026-01-01 00:00:00', '2026-02-28 23:59:59'],
    'current month' => ['first day of this month 00:00:00', 'now'],
]);

it('explains that Matomo charts have no hourly data instead of plotting zeros', function(string $widgetClass, string $period) {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [[]], $history);

    expect(fn() => $source->fetchData(new WidgetData(['widget' => new $widgetClass(), 'period' => $period, 'metric' => 'nb_visits'])))
        ->toThrow(Exception::class, 'Hourly charts aren’t available for Matomo. Choose a longer period, or use a Counter widget for this period.');
    expect($history)->toBe([]);
})->with([[Line::class, Today::class], [Bar::class, Yesterday::class]]);

it('still reads Matomo counters and breakdowns for hourly periods', function() {
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [['nb_visits' => 40], [['label' => 'Australia', 'nb_visits' => 30]]], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Today::class, 'metric' => 'nb_visits'])))->toBe(['total' => 40])
        ->and($source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Today::class, 'metric' => 'nb_visits', 'dimension' => 'country'])))->toBe(['Australia' => 30]);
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
