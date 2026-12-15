<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\models\Preset;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;

it('keeps a preset widget source handle that has no source on this environment', function() {
    $preset = new Preset(['name' => 'Unresolved source', 'handle' => 'unresolvedSource', 'widgets' => [
        ['type' => Counter::class, 'source' => 'presetSourceNotHere', 'canonicalMetric' => 'visitors', 'width' => 1],
    ]]);

    $widget = $preset->getWidgets()[0];
    $config = Metrix::$plugin->getPresets()->createPresetConfig($preset);

    expect($widget->getSource())->toBeNull()
        ->and($widget->sourceId)->toBeNull()
        ->and($config['widgets'][0]['source'] ?? null)->toBe('presetSourceNotHere');
});

it('serialises the resolved source once an unresolved preset widget handle is replaced', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    $projectConfig = Craft::$app->getProjectConfig();
    $configVersion = Craft::$app->getInfo()->configVersion;
    $originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $sources = new Sources());

    try {
        $source = new Plausible(['name' => 'Preset fallback', 'handle' => 'presetFallbackSource', 'apiKey' => 'fixture', 'siteId' => 'example.test']);
        expect($sources->saveSource($source))->toBeTrue();

        $widget = Metrix::$plugin->getWidgets()->createWidget(['type' => Counter::class, 'source' => 'presetSourceNotHere', 'canonicalMetric' => 'visitors']);
        expect($widget->getSerializedWidget()['source'] ?? null)->toBe('presetSourceNotHere');

        // Editor and apply-preset fall back to a configured source object.
        $widget->setSource($source);
        expect($widget->getSerializedWidget()['source'] ?? null)->toBe('presetFallbackSource');

        // An unresolved handle followed by one that resolves keeps only the resolved source.
        $widget->setSource('presetSourceStillNotHere');
        expect($widget->getSerializedWidget()['source'] ?? null)->toBe('presetSourceStillNotHere');
        $widget->setSource('presetFallbackSource');
        expect($widget->getSerializedWidget()['source'] ?? null)->toBe('presetFallbackSource')
            ->and($widget->sourceId)->toBe($source->id);
    } finally {
        $projectConfig->saveModifiedConfigData();
        $transaction->rollBack();
        $projectConfig->reset();
        Craft::$app->getInfo()->configVersion = $configVersion;
        Metrix::$plugin->set('sources', $originalSources);
    }
});
