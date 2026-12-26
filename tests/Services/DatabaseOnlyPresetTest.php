<?php

declare(strict_types=1);

use craft\helpers\StringHelper;
use craft\services\ProjectConfig;
use verbb\metrix\Metrix;
use verbb\metrix\models\Preset;
use verbb\metrix\records\Preset as PresetRecord;
use verbb\metrix\services\Presets;

// Installing Metrix 2.0.7 to 2.3.0 from project config with no presets left presets that are only in the database.

beforeEach(function() {
    $this->projectConfig = Craft::$app->getProjectConfig();
    $this->writeYaml = $this->projectConfig->writeYamlAutomatically;
    $this->projectConfig->writeYamlAutomatically = false;
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->configVersion = Craft::$app->getInfo()->configVersion;
    $this->presets = Metrix::$plugin->getPresets();

    // The project config listeners belong to this service instance, so clear its list instead of replacing it.
    $this->forget = fn() => (new ReflectionProperty(Presets::class, '_presets'))->setValue($this->presets, null);

    // Craft handles a project config path once per request, so start each step from the stored config.
    $this->newRequest = function(): void {
        $this->projectConfig->saveModifiedConfigData();
        $this->projectConfig->reset();
        ($this->forget)();
    };

    $suffix = bin2hex(random_bytes(4));
    $this->record = new PresetRecord();
    $this->record->name = 'Bundled ' . $suffix;
    $this->record->handle = 'bundled' . $suffix;
    $this->record->enabled = true;
    $this->record->sortOrder = 7;
    $this->record->widgets = [];
    $this->record->uid = StringHelper::UUID();
    $this->record->save(false);

    $this->managed = new Preset(['name' => 'Managed ' . $suffix, 'handle' => 'managed' . $suffix]);
    expect($this->presets->savePreset($this->managed))->toBeTrue();
    ($this->newRequest)();
});

afterEach(function() {
    $this->projectConfig->saveModifiedConfigData();
    $this->transaction->rollBack();
    Craft::$app->getCache()->delete(ProjectConfig::STORED_CACHE_KEY);
    $this->projectConfig->reset();
    $this->projectConfig->writeYamlAutomatically = $this->writeYaml;
    Craft::$app->getInfo()->configVersion = $this->configVersion;
    ($this->forget)();
});

it('deletes a preset that project config doesn’t have', function() {
    $before = $this->projectConfig->get('metrix');

    expect($this->presets->deletePresetById($this->record->id))->toBeTrue()
        ->and($this->presets->getPresetById($this->record->id))->toBeNull();

    ($this->newRequest)();

    expect($this->presets->getPresetById($this->record->id))->toBeNull()
        ->and($this->projectConfig->get('metrix'))->toBe($before);
});

it('still deletes a preset through project config when it has it', function() {
    expect($this->presets->deletePresetById($this->managed->id))->toBeTrue();
    ($this->newRequest)();

    expect($this->presets->getPresetById($this->managed->id))->toBeNull()
        ->and($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY . '.' . $this->managed->uid))->toBeNull();
});

it('reorders presets with and without project config together', function() {
    $this->presets->reorderPresets([$this->managed->id, $this->record->id]);
    ($this->newRequest)();

    expect((int)$this->presets->getPresetById($this->managed->id)->sortOrder)->toBe(1)
        ->and($this->presets->getPresetById($this->record->id)->sortOrder)->toBe(2)
        ->and($this->presets->getPresetById($this->record->id)->name)->toBe($this->record->name)
        // Project config keeps the managed preset's order, and doesn't gain the other preset.
        ->and($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY . '.' . $this->managed->uid . '.sortOrder'))->toBe(1)
        ->and($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY . '.' . $this->record->uid))->toBeNull();
});
