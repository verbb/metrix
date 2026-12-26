<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\widgets\Counter;

beforeEach(function() {
    $this->negativeCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->negativeCacheEnabled;
});

// Google Analytics revenue is net of refunds, so a period's total can be negative.
it('leaves the change out when the previous total was negative', function(string $current, string $previous, ?float $change) {
    $source = new class extends GoogleAnalytics {
        public array $totals = [];

        public function request(string $method = 'GET', string $uri = '', array $options = [])
        {
            return ['rows' => [['metricValues' => [['value' => array_shift($this->totals)]]]]];
        }
    };
    $source->handle = 'negative-' . bin2hex(random_bytes(8));
    $source->propertyId = 'properties/1';
    $source->totals = [$current, $previous];

    $widget = new Counter(['period' => Last7Days::class, 'inheritPeriod' => false, 'metric' => 'purchaseRevenue']);
    $widget->setSource($source);

    expect($widget->getWidgetData()['rows'][0][1])->toBe($change);
})->with([
    'loss to profit' => ['500', '-100', null],
    'smaller loss' => ['-50.5', '-100', null],
    'larger loss' => ['-300', '-100', null],
    'loss to nothing' => ['0', '-100', null],
    'same loss' => ['-100', '-100', 0.0],
    'profit to loss' => ['-100', '100', -200.0],
]);
