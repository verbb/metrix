<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Pie;
use verbb\metrix\widgets\Table;

// Plausible's Stats API v2 rejects event metrics (`pageviews`, `events`) broken down by session dimensions
// (`visit:entry_page`, `visit:exit_page`), so those pairs must not be sent as they are.
it('reads Plausible page views by entry and exit page from visits', function(string $widget, string $dimension) {
    $source = new Plausible(['siteId' => 'fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['results' => [
        ['metrics' => [42], 'dimensions' => ['/']],
        ['metrics' => [7], 'dimensions' => ['/blog']],
    ]]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new $widget(), 'period' => Last7Days::class, 'metric' => 'pageviews', 'dimension' => $dimension, 'limit' => 10]));
    $payload = json_decode((string)$history[0]['request']->getBody(), true);

    expect($payload['metrics'])->toBe(['visits'])
        ->and($payload['dimensions'])->toBe([$dimension])
        ->and($payload['order_by'])->toBe([['visits', 'desc']])
        ->and($data)->toBe(['/' => 42, '/blog' => 7]);
})->with([
    'table entry page' => [Table::class, 'visit:entry_page'],
    'table exit page' => [Table::class, 'visit:exit_page'],
    'pie entry page' => [Pie::class, 'visit:entry_page'],
]);

it('explains that Plausible does not report events by entry or exit page', function(string $dimension, string $message) {
    $source = new Plausible(['siteId' => 'fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['results' => []]], $history);

    expect(fn() => $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => 'events', 'dimension' => $dimension, 'limit' => 10])))
        ->toThrow(Exception::class, $message);
    expect($history)->toBe([]);
})->with([
    ['visit:entry_page', 'Plausible doesn’t report Events by Entry Page. Choose one of these metrics instead: Unique Visitors, Page Views, Bounce Rate, Visit Duration.'],
    ['visit:exit_page', 'Plausible doesn’t report Events by Exit Page.'],
]);

it('keeps the requested Plausible metric for other breakdowns', function(string $metric, string $dimension) {
    $source = new Plausible(['siteId' => 'fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['results' => [['metrics' => [3], 'dimensions' => ['x']]]]], $history);
    $source->fetchData(new WidgetData(['widget' => new Table(), 'period' => Last7Days::class, 'metric' => $metric, 'dimension' => $dimension, 'limit' => 10]));
    $payload = json_decode((string)$history[0]['request']->getBody(), true);

    expect($payload['metrics'])->toBe([$metric])->and($payload['dimensions'])->toBe([$dimension]);
})->with([
    ['pageviews', 'event:page'],
    ['events', 'visit:source'],
    ['visitors', 'visit:entry_page'],
    ['bounce_rate', 'visit:exit_page'],
]);
