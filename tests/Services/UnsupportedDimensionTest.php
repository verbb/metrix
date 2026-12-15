<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Pie;
use verbb\metrix\widgets\Table;

beforeEach(function() {
    $this->unsupportedDimensionCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;

    // Plausible maps most Common dimensions, but not `region` or `os`.
    $this->unsupportedDimensionSource = new class extends Plausible {
        public array $requests = [];

        public function fetchData(WidgetDataInterface $data): array
        {
            $this->requests[] = $data->dimension;

            return $data->dimension ? ['/pricing' => 3] : ['2026-03-01' => 3];
        }
    };
    $this->unsupportedDimensionSource->name = 'Marketing site';
    $this->unsupportedDimensionSource->handle = 'unsupported-dimension-' . bin2hex(random_bytes(8));
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->unsupportedDimensionCacheEnabled;
});

it('explains a Common dimension the source cannot resolve instead of fetching data', function(string $type, array $config) {
    $widget = new $type(['period' => Last7Days::class, 'canonicalMetric' => 'pageviews', ...$config]);
    $widget->setSource($this->unsupportedDimensionSource);

    expect(fn() => $widget->getWidgetData())
        ->toThrow(Exception::class, 'Region isn’t available for the “Marketing site” source. Edit the widget to choose another dimension.')
        ->and($this->unsupportedDimensionSource->requests)->toBe([]);
})->with([
    'table' => [Table::class, ['canonicalDimension' => 'region']],
    'pie' => [Pie::class, ['canonicalDimension' => 'region']],
    'picker value' => [Table::class, ['dimension' => '__canonical__:region']],
]);

it('still fetches supported Common, native and plot dimensions', function(string $type, array $config, array $requests) {
    $widget = new $type(['period' => Last7Days::class, 'canonicalMetric' => 'pageviews', ...$config]);
    $widget->setSource($this->unsupportedDimensionSource);
    $widget->getWidgetData();

    expect($this->unsupportedDimensionSource->requests)->toBe($requests);
})->with([
    'common' => [Table::class, ['canonicalDimension' => 'page'], ['event:page']],
    'native' => [Table::class, ['dimension' => 'visit:os'], ['visit:os']],
    // Plot widgets have no breakdown, so the current and previous periods are fetched as usual.
    'line ignores dimensions' => [Line::class, ['canonicalDimension' => 'region'], [null, null]],
]);
