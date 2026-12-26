<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetData;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\helpers\Schema;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Realtime;
use verbb\metrix\widgets\Table;

beforeEach(function() {
    $this->unsupportedMetricCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;

    // GoatCounter only maps visitors and page views.
    $this->unsupportedMetricSource = new class extends GoatCounter {
        public array $requests = [];

        public function fetchData(WidgetDataInterface $data): array
        {
            $this->requests[] = $data->metric;

            return ['total' => 1234];
        }
    };
    $this->unsupportedMetricSource->name = 'Marketing site';
    $this->unsupportedMetricSource->handle = 'unsupported-metric-' . bin2hex(random_bytes(8));
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->unsupportedMetricCacheEnabled;
});

it('explains a Common metric the source cannot resolve instead of fetching data', function(string $type, array $config) {
    $widget = new $type(['period' => Last7Days::class, ...$config]);
    $widget->setSource($this->unsupportedMetricSource);

    expect(fn() => $widget->getWidgetData())
        ->toThrow(Exception::class, 'Bounce rate isn’t available for the “Marketing site” source. Edit the widget to choose another metric.')
        ->and($this->unsupportedMetricSource->requests)->toBe([]);
})->with([
    'counter' => [Counter::class, ['canonicalMetric' => 'bounce_rate']],
    'line' => [Line::class, ['canonicalMetric' => 'bounce_rate']],
    'table' => [Table::class, ['canonicalMetric' => 'bounce_rate', 'canonicalDimension' => 'page']],
    'picker value' => [Counter::class, ['metric' => '__canonical__:bounce_rate']],
]);

it('still fetches supported Common and native metrics, and widgets without one', function(array $config, ?string $metric) {
    $widget = new Counter(['period' => Last7Days::class, ...$config]);
    $widget->setSource($this->unsupportedMetricSource);

    expect($widget->getWidgetData()['rows'][0][0])->toBe(1234)
        ->and($this->unsupportedMetricSource->requests)->toBe([$metric, $metric]);
})->with([
    'common' => [['canonicalMetric' => 'visitors'], 'visitors'],
    'native' => [['metric' => 'custom'], 'custom'],
    'none' => [[], null],
]);

it('ignores a leftover Common metric on realtime widgets', function() {
    $source = new class extends Umami {
        public function fetchRealtimeData(WidgetDataInterface $widgetData): array
        {
            return ['total' => 4];
        }
    };
    $source->name = 'Marketing site';
    $source->handle = 'realtime-metric-' . bin2hex(random_bytes(8));
    $widget = new Realtime(['canonicalMetric' => 'events']);
    $widget->setSource($source);

    expect($widget->getResolvedMetric())->toBeNull()
        ->and($widget->getWidgetData())->toHaveKey('_meta');
});

it('ignores a leftover Common metric on custom widgets without a metric field', function() {
    // Changing a saved widget's type keeps the attributes of the old one, and this form can't clear the metric.
    $widget = new class(['period' => Last7Days::class, 'canonicalMetric' => 'bounce_rate']) extends Counter {
        public static function getDataType(): string
        {
            return WidgetData::class;
        }

        public static function getSettingsSchema(): array
        {
            return [Schema::sources(), Schema::titles(), Schema::periods()];
        }
    };
    $widget->setSource($this->unsupportedMetricSource);

    expect($widget->getWidgetData())->toHaveKey('_meta')
        ->and($this->unsupportedMetricSource->requests)->toBe([null]);
});
