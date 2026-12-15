<?php

declare(strict_types=1);

use verbb\metrix\models\Preset;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Table;

it('stores Common picker values from the preset editor as canonical fields', function() {
    $preset = new Preset();
    $preset->setWidgets([
        ['type' => Table::class, 'metric' => '__canonical__:visitors', 'canonicalMetric' => null, 'dimension' => '__canonical__:page', 'canonicalDimension' => null, 'width' => 1],
    ]);

    $widget = $preset->getWidgets()[0];

    expect($widget->metric)->toBeNull()
        ->and($widget->canonicalMetric)->toBe('visitors')
        ->and($widget->dimension)->toBeNull()
        ->and($widget->canonicalDimension)->toBe('page')
        ->and($widget->getMetricLabel())->toBe('Unique visitors')
        ->and($preset->getSerializedWidgets()[0]['metric'])->toBeNull()
        ->and($preset->getSerializedWidgets()[0]['canonicalMetric'])->toBe('visitors');
});

it('clears a stale canonical metric when the preset editor picks a provider metric', function() {
    $preset = new Preset();
    $preset->setWidgets([
        ['type' => Counter::class, 'metric' => 'visits', 'metricLabel' => 'Visits', 'canonicalMetric' => 'visitors', 'width' => 1],
    ]);

    $widget = $preset->getWidgets()[0];
    $widget->setSource(new Umami(['handle' => 'presetPickerUmami']));

    expect($widget->metric)->toBe('visits')
        ->and($widget->canonicalMetric)->toBeNull()
        ->and($widget->getMetricLabel())->toBe('Visits')
        ->and($widget->getFrontEndData()['metric'])->toBe('visits');
});

it('keeps canonical preset widgets unchanged through an editor round trip', function() {
    $widget = new Counter(['canonicalMetric' => 'pageviews', 'width' => 1]);
    $preset = new Preset();
    $preset->setWidgets([$widget->getFrontEndData()]);

    $restored = $preset->getWidgets()[0];

    expect($restored->metric)->toBeNull()
        ->and($restored->canonicalMetric)->toBe('pageviews');
});

it('clears a stale canonical dimension when the preset editor changes the widget type', function() {
    // The editor posts an empty dimension and keeps the old canonical one when a Pie becomes a Counter.
    $preset = new Preset();
    $preset->setWidgets([
        ['type' => Counter::class, 'metric' => '__canonical__:visitors', 'canonicalMetric' => 'visitors', 'dimension' => '', 'canonicalDimension' => 'device', 'inheritPeriod' => true, 'width' => 1],
    ]);

    $widget = $preset->getWidgets()[0];

    expect($widget->canonicalMetric)->toBe('visitors')
        ->and($widget->canonicalDimension)->toBeNull()
        ->and($widget->getDisplayTitle())->toBe('Unique visitors');
});
