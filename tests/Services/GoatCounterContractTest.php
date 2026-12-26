<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\Last12Months;
use verbb\metrix\periods\Today;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Table;

it('uses GoatCounter hourly values for hourly charts', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['stats' => [['day' => '2026-09-14', 'daily' => 13, 'hourly' => [4, 9]]]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Today::class, 'metric' => 'visitors']));

    expect($data)->toBe(['2026-09-14 00:00:00' => 4, '2026-09-14 01:00:00' => 9]);
});

it('uses GoatCounter monthly totals once per month', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['stats' => [
        ['day' => '2026-08-01', 'daily' => 4, 'monthly' => 13],
        ['day' => '2026-08-02', 'daily' => 9],
        ['day' => '2026-09-01', 'daily' => 1, 'monthly' => 1],
    ]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last12Months::class, 'metric' => 'visitors']));

    expect($data)->toBe(['2026-08-01' => 13, '2026-09-01' => 1]);
});

it('adds up GoatCounter days when there are no monthly totals', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['stats' => [
        ['day' => '2026-07-31', 'daily' => 0],
        ['day' => '2026-08-01', 'daily' => 4],
        ['day' => '2026-08-02', 'daily' => 9],
        ['day' => '2026-09-01', 'daily' => 1],
    ]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last12Months::class, 'metric' => 'visitors']));

    expect($data)->toBe(['2026-08-01' => 13, '2026-09-01' => 1]);
});

it('retains empty and zero GoatCounter dimension labels', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['stats' => [['name' => '', 'count' => 20], ['name' => '0', 'count' => 10]]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'visitors', 'dimension' => 'toprefs', 'limit' => 5]));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($data)->toBe(['' => 20, 0 => 10])->and((int)$query['limit'])->toBe(5);
});

it('labels GoatCounter screen sizes by ID when they have no name', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['stats' => [
        ['id' => 'phone', 'name' => '', 'count' => 120],
        ['id' => 'desktop', 'name' => 'Computer monitors', 'count' => 300],
        ['id' => 'unknown', 'name' => '', 'count' => 0],
    ]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'visitors', 'dimension' => 'sizes', 'limit' => 5]));

    // GoatCounter before 2.6.0 names each size, so a name still wins.
    expect($data)->toBe(['phone' => 120, 'Computer monitors' => 300, 'unknown' => 0]);
});

it('sends the GoatCounter JSON content type', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);

    ProviderUrl::setResolver(static fn() => ['93.184.216.34']);

    try {
        expect($source->getClient()->getConfig('headers')['Content-Type'] ?? null)->toBe('application/json');
    } finally {
        ProviderUrl::setResolver(null);
    }
});

it('uses the first recorded GoatCounter hit for All Time', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['sites' => [['first_hit_at' => '2020-02-03T10:00:00Z', 'created_at' => '2021-01-01T00:00:00Z']]], ['total' => 42]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new \verbb\metrix\widgets\Counter(), 'period' => \verbb\metrix\periods\AllTime::class, 'metric' => 'visitors']));
    parse_str($history[1]['request']->getUri()->getQuery(), $query);

    expect($data)->toBe(['total' => 42])->and(new DateTime($query['start']))->toEqual(new DateTime('2020-02-03T00:00:00Z'));
});

it('paginates GoatCounter dimension reports beyond 100 rows', function(string $dimension, string $collection, string $label) {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    $rows = array_map(fn($i) => [$label => 'row-' . $i, 'path_id' => $i, 'count' => 200 - $i], range(1, 100));
    ProviderHttp::mock($source, [[$collection => $rows, 'more' => true], [$collection => [[$label => 'last', 'path_id' => 101, 'count' => 1]], 'more' => false]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'visitors', 'dimension' => $dimension, 'limit' => 101]));

    expect($data)->toHaveCount(101)->and(count($history))->toBe(2);
    parse_str($history[1]['request']->getUri()->getQuery(), $query);
    expect((int)$query['limit'])->toBe(1);
    expect($dimension === 'pages' ? $query['exclude_paths'] : $query['offset'])->toBe($dimension === 'pages' ? implode(',', range(1, 100)) : '100');
})->with([['pages', 'hits', 'path'], ['toprefs', 'stats', 'name']]);

it('adds GoatCounter referrers and tagged links with the same name', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['stats' => [
        ['name' => 'Google', 'count' => 900, 'ref_scheme' => 'g'],
        ['name' => 'partner.example', 'count' => 310, 'ref_scheme' => 'h'],
        ['name' => 'Google', 'count' => 40, 'ref_scheme' => 'c'],
        ['name' => 'google', 'count' => 5, 'ref_scheme' => 'c'],
    ]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'visitors', 'dimension' => 'toprefs', 'limit' => 5]));

    expect($data)->toBe(['Google' => 940, 'partner.example' => 310, 'google' => 5]);
});

it('asks GoatCounter for fewer pages at a time over a long period', function(string $dimension, string $start, int $limit, array $limits) {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    $pages = $dimension === 'pages';
    $responses = [];
    $id = 0;

    foreach ($limits as $count) {
        $rows = array_map(fn($i) => [$pages ? 'path' : 'name' => '/page-' . $i, 'path_id' => $i, 'count' => 1000 - $i], range($id + 1, $id + $count));
        $responses[] = [$pages ? 'hits' : 'stats' => $rows, 'more' => true];
        $id += $count;
    }

    ProviderHttp::mock($source, $responses, $history);
    $range = ['start' => new DateTime($start . 'T00:00:00Z'), 'end' => new DateTime('2026-12-25T12:00:00Z')];
    $data = Last7Days::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'visitors', 'dimension' => $dimension, 'limit' => $limit])));
    $queries = array_map(function(array $entry) {
        parse_str($entry['request']->getUri()->getQuery(), $query);

        return $query;
    }, $history);

    expect(array_map('intval', array_column($queries, 'limit')))->toBe($limits)
        ->and($data)->toHaveCount($limit)
        ->and(array_key_last($data))->toBe('/page-' . $limit);

    if ($pages && count($limits) > 1) {
        expect(end($queries)['exclude_paths'])->toBe(implode(',', range(1, $limit - end($limits))));
    }
})->with([
    '100 pages, 1,000 days' => ['pages', '2024-03-31', 100, [100]],
    '100 pages, 1,001 days' => ['pages', '2024-03-30', 100, [99, 1]],
    '100 pages, about five years' => ['pages', '2021-12-25', 100, [54, 46]],
    '100 pages, about eight years' => ['pages', '2018-12-25', 100, [34, 34, 32]],
    '10 pages, about eight years' => ['pages', '2018-12-25', 10, [10]],
    '100 referrers, about eight years' => ['toprefs', '2018-12-25', 100, [100]],
    '101 pages, a week' => ['pages', '2026-12-19', 101, [100, 1]],
]);

it('stays within GoatCounter’s four requests a second for 100 pages over All Time', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    $page = fn(int $from, int $count): array => ['hits' => array_map(fn($i) => ['path' => '/page-' . $i, 'path_id' => $i, 'count' => 1], range($from, $from + $count - 1)), 'more' => true];
    ProviderHttp::mock($source, [
        ['sites' => [['first_hit_at' => (new DateTime('-6 years'))->format(DATE_ATOM)]]],
        $page(1, 45),
        $page(46, 45),
        $page(91, 10),
    ], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => \verbb\metrix\periods\AllTime::class, 'metric' => 'visitors', 'dimension' => 'pages', 'limit' => 100]));

    expect($data)->toHaveCount(100)->and($history)->toHaveCount(4);
});

it('retries a GoatCounter rate limit once and preserves the query', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [new \GuzzleHttp\Psr7\Response(429, ['X-Rate-Limit-Reset' => '0'], '{"error":"rate limited"}'), ['total' => 42]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new \verbb\metrix\widgets\Counter(), 'period' => Last7Days::class, 'metric' => 'visitors']));

    expect($data)->toBe(['total' => 42])->and(count($history))->toBe(2)
        ->and((string)$history[1]['request']->getUri())->toBe((string)$history[0]['request']->getUri());
});

it('preserves GoatCounter request timezone offsets and partial period boundaries', function() {
    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['total' => 42]], $history);
    $range = ['start' => new DateTime('2026-10-01T00:00:00+10:00'), 'end' => new DateTime('2026-10-05T12:30:00+11:00')];
    Last7Days::withDateRange($range, fn() => $source->fetchData(new WidgetData(['widget' => new \verbb\metrix\widgets\Counter(), 'period' => Last7Days::class, 'metric' => 'visitors'])));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect((new DateTime($query['start']))->getTimestamp())->toBe($range['start']->getTimestamp())
        ->and((new DateTime($query['end']))->getTimestamp())->toBe($range['end']->getTimestamp());
});
