<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\models\Preset;
use verbb\metrix\periods\LastWeek;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;

// The preset editor posts back the data it was given for every widget, so that data has to hold what was stored.

beforeEach(function() {
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->sources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $sources = new Sources());
    expect($sources->saveSource(new Plausible(['name' => 'Editor source', 'handle' => 'editorSource', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test'])))->toBeTrue();

    $this->widget = fn(string $source, ?string $period): Preset => new Preset(['widgets' => [
        ['type' => Counter::class, 'source' => $source, 'canonicalMetric' => 'visitors', 'period' => $period, 'inheritPeriod' => false, 'width' => 1],
    ]]);

    // Opens the preset in the editor and saves it, without changing its widgets.
    $this->saveAgain = function(Preset $preset): array {
        $posted = json_decode(json_encode($preset->getComponentSettings()['widgets']), true);

        return Metrix::$plugin->getPresets()->createPresetConfig(new Preset(['widgets' => $posted]))['widgets'][0];
    };
});

afterEach(function() {
    $this->transaction->rollBack();
    Metrix::$plugin->set('sources', $this->sources);
});

it('keeps a period that isn’t registered here when the preset is saved again', function(string $source) {
    $config = ($this->saveAgain)(($this->widget)($source, 'modules\\sitemodule\\Quarter'));

    expect($config['period'])->toBe('modules\\sitemodule\\Quarter')
        ->and($config['inheritPeriod'])->toBeFalse()
        ->and($config['source'])->toBe($source);
})->with(['a source that exists' => 'editorSource', 'a source that doesn’t' => 'productionOnlySource']);

it('still keeps a registered period', function() {
    expect(($this->saveAgain)(($this->widget)('editorSource', LastWeek::class))['period'])->toBe(LastWeek::class);
});

it('still treats the period as unavailable outside the preset editor', function() {
    $widget = ($this->widget)('editorSource', 'modules\\sitemodule\\Quarter')->getWidgets()[0];

    expect($widget->getFrontEndData()['period'])->toBeNull()
        ->and($widget->getResolvedPeriod())->toBeNull();
});
