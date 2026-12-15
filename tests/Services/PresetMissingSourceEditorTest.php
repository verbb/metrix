<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\models\Preset;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Table;

it('keeps a preset widget’s source in the editor when that source doesn’t exist on this environment', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    $originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $sources = new Sources());

    try {
        $source = new Plausible(['name' => 'Editor fallback', 'handle' => 'editorFallbackSource', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test']);
        expect($sources->saveSource($source))->toBeTrue();

        $preset = new Preset(['name' => 'Missing source', 'handle' => 'missingSourceEditor', 'widgets' => [
            ['type' => Table::class, 'source' => 'productionOnlySource', 'canonicalMetric' => 'pageviews', 'canonicalDimension' => 'page', 'width' => 2],
            ['type' => Counter::class, 'source' => 'productionOnlySource', 'canonicalMetric' => 'visitors', 'width' => 1],
            ['type' => Counter::class, 'canonicalMetric' => 'visitors', 'width' => 1],
            ['type' => Counter::class, 'source' => 'editorFallbackSource', 'canonicalMetric' => 'pageviews', 'width' => 1],
        ]]);

        $settings = $preset->getComponentSettings();
        $widgets = $settings['widgets'];
        $missingOptions = array_values(array_filter($settings['unavailableSources'], fn($option) => $option['value'] === 'productionOnlySource'));

        // The missing source stays on its widgets, with their other settings, and is offered once as unavailable.
        expect(array_column($widgets, 'source'))->toBe(['productionOnlySource', 'productionOnlySource', 'editorFallbackSource', 'editorFallbackSource'])
            ->and($widgets[0]['metric'])->toBe('__canonical__:pageviews')
            ->and($widgets[0]['dimension'])->toBe('__canonical__:page')
            ->and($widgets[0]['width'])->toBe('2')
            ->and($missingOptions)->toBe([['label' => 'productionOnlySource (unavailable)', 'value' => 'productionOnlySource']])
            ->and(array_column($settings['sources'], 'value'))->toBe(['editorFallbackSource']);

        // Saving the editor's widgets as they were posted keeps the handle in the preset config.
        $saved = new Preset(['widgets' => json_decode(json_encode($widgets), true)]);
        $config = Metrix::$plugin->getPresets()->createPresetConfig($saved);

        expect(array_map(fn($widget) => $widget['source'] ?? null, $config['widgets']))
            ->toBe(['productionOnlySource', 'productionOnlySource', 'editorFallbackSource', 'editorFallbackSource'])
            ->and($config['widgets'][0]['canonicalMetric'] ?? null)->toBe('pageviews')
            ->and($config['widgets'][0]['canonicalDimension'] ?? null)->toBe('page');

        // Picking another source in the editor moves the widget to it.
        $picked = json_decode(json_encode($widgets), true);
        $picked[1]['source'] = 'editorFallbackSource';
        $config = Metrix::$plugin->getPresets()->createPresetConfig(new Preset(['widgets' => $picked]));

        expect($config['widgets'][1]['source'] ?? null)->toBe('editorFallbackSource');
    } finally {
        $transaction->rollBack();
        Metrix::$plugin->set('sources', $originalSources);
    }
});
