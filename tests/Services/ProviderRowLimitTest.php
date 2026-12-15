<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Pie;
use verbb\metrix\widgets\Table;

it('asks Plausible for the top rows by the widget metric up to the row limit', function(string $widgetClass, ?int $limit, int $expected) {
    $source = new Plausible();
    $history = [];
    ProviderHttp::mock($source, [['results' => [['metrics' => [7], 'dimensions' => ['/a']]]]], $history);
    $source->fetchData(new WidgetData(['widget' => new $widgetClass(['limit' => $limit]), 'period' => Last7Days::class, 'metric' => 'bounce_rate', 'dimension' => 'event:page']));
    $payload = json_decode((string)$history[0]['request']->getBody(), true);

    expect($payload['order_by'])->toBe([['bounce_rate', 'desc']])
        ->and($payload['pagination'])->toBe(['limit' => $expected]);
})->with([
    'table default' => [Table::class, null, 10],
    'table 25' => [Table::class, 25, 25],
    'pie over the maximum' => [Pie::class, 900, 500],
]);

it('leaves Plausible counter and chart queries unlimited', function(string $widgetClass) {
    $source = new Plausible();
    $history = [];
    ProviderHttp::mock($source, [['results' => []]], $history);
    $source->fetchData(new WidgetData(['widget' => new $widgetClass(), 'period' => Last7Days::class, 'metric' => 'visitors']));
    $payload = json_decode((string)$history[0]['request']->getBody(), true);

    expect($payload)->not->toHaveKeys(['order_by', 'pagination']);
})->with([Counter::class, Line::class]);

it('asks Fathom for grouped rows up to the row limit', function() {
    $source = new Fathom();
    $history = [];
    ProviderHttp::mock($source, [[['visits' => '3', 'pathname' => '/a']]], $history);
    $source->fetchData(new WidgetData(['widget' => new Table(['limit' => 25]), 'period' => Last7Days::class, 'metric' => 'visitors', 'dimension' => 'page']));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($query)->toMatchArray(['field_grouping' => 'pathname', 'sort_by' => 'visits:desc', 'limit' => '25']);
});

it('leaves Fathom date-grouped queries unlimited', function() {
    $source = new Fathom();
    $history = [];
    ProviderHttp::mock($source, [[]], $history);
    $source->fetchData(new WidgetData(['widget' => new Line(), 'period' => Last7Days::class, 'metric' => 'pageviews']));
    parse_str($history[0]['request']->getUri()->getQuery(), $query);

    expect($query)->toHaveKey('date_grouping')->not->toHaveKey('limit');
});
