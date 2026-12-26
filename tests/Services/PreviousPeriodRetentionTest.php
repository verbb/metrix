<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\periods\Last12Months;
use verbb\metrix\sources\Cloudflare;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;

// Cloudflare keeps about a year of daily data, so Last 12 Months has figures while the period before it is refused.

beforeEach(function() {
    $this->retentionCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->retentionCacheEnabled;
});

function retentionWidget(string $type, array $responses, array &$history): Counter|Line
{
    $source = new Cloudflare(['handle' => 'retention-' . bin2hex(random_bytes(8)), 'apiToken' => 'fixture', 'zoneId' => 'fixture']);
    ProviderHttp::mock($source, $responses, $history);
    $widget = new $type(['period' => Last12Months::class, 'inheritPeriod' => false, 'metric' => 'requests']);
    $widget->setSource($source);

    return $widget;
}

function retentionCurrent(): array
{
    return ['data' => ['viewer' => ['zones' => [['httpRequests1dGroups' => [
        ['dimensions' => ['date' => (new DateTime())->format('Y-m-01')], 'sum' => ['requests' => 1000]],
    ]]]]]];
}

dataset('retention refusals', [
    'HTTP 400' => [400],
    'GraphQL error' => [200],
]);

function retentionError(int $status, string ...$messages): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode(['data' => null, 'errors' => array_map(fn($message) => ['message' => $message], $messages)]));
}

it('shows a counter without a change when the previous period is too old', function(int $status) {
    $history = [];
    $data = retentionWidget(Counter::class, [retentionCurrent(), retentionError($status, 'cannot request data older than 31536000s')], $history)->getWidgetData();

    expect($data['rows'])->toBe([[1000, null]])->and($history)->toHaveCount(2);
})->with('retention refusals');

it('shows a chart without a comparison when the previous period is too old', function(int $status) {
    $history = [];
    $data = retentionWidget(Line::class, [retentionCurrent(), retentionError($status, 'cannot request data older than 31536000s')], $history)->getWidgetData();

    expect(array_sum(array_column($data['rows'], 1)))->toBe(1000)
        ->and($data['cols'])->toHaveCount(2)
        ->and($data)->not->toHaveKey('comparisonRows');
})->with('retention refusals');

it('remembers that the previous period is too old', function() {
    Metrix::$plugin->getSettings()->enableCache = true;
    $history = [];
    $widget = retentionWidget(Counter::class, [retentionCurrent(), retentionError(400, 'cannot request data older than 31536000s')], $history);

    expect($widget->getWidgetData()['rows'])->toBe([[1000, null]])
        ->and($widget->getWidgetData()['rows'])->toBe([[1000, null]])
        ->and($history)->toHaveCount(2);
});

it('still reports other failures of the previous period', function(string $type, int $status) {
    $history = [];
    $widget = retentionWidget($type, [retentionCurrent(), retentionError($status, 'not authorized for that zone')], $history);

    expect(fn() => $widget->getWidgetData())->toThrow(Exception::class)
        ->and($history)->toHaveCount(2);
})->with([Counter::class, Line::class])->with('retention refusals');

it('still reports another error that comes with the refusal', function(string $type, int $status) {
    $history = [];
    $widget = retentionWidget($type, [retentionCurrent(), retentionError($status, 'cannot request data older than 31536000s', 'not authorized for that zone')], $history);

    expect(fn() => $widget->getWidgetData())->toThrow(Exception::class)
        ->and($history)->toHaveCount(2);
})->with([Counter::class, Line::class])->with('retention refusals');

it('still reports a chosen period that is too old', function(int $status) {
    $history = [];
    $widget = retentionWidget(Counter::class, [retentionError($status, 'cannot request data older than 31536000s')], $history);

    expect(fn() => $widget->getWidgetData())->toThrow(Exception::class)
        ->and($history)->toHaveCount(1);
})->with('retention refusals');
