<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;

beforeEach(function() {
    $this->counterCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->counterCacheEnabled;
});

// A previous period with no data has no percentage change, so the Counter shows "-" instead of an unchanged 0%.
it('compares counter totals with the previous period', function(int $current, int $previous, ?float $change) {
    $source = new Plausible(['handle' => 'counter-' . bin2hex(random_bytes(8)), 'siteId' => 'fixture.invalid', 'apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [
        ['results' => [['metrics' => [$current], 'dimensions' => []]]],
        ['results' => [['metrics' => [$previous], 'dimensions' => []]]],
    ], $history);

    $widget = new Counter(['period' => Last7Days::class, 'inheritPeriod' => false, 'metric' => 'visitors']);
    $widget->setSource($source);
    $data = $widget->getWidgetData();

    expect($history)->toHaveCount(2)
        ->and($data['rows'])->toBe([[$current, $change]]);
})->with([
    'no previous data' => [500, 0, null],
    'no data in either period' => [0, 0, 0.0],
    'unchanged' => [500, 500, 0.0],
    'doubled' => [500, 250, 100.0],
    'dropped to nothing' => [0, 250, -100.0],
]);
