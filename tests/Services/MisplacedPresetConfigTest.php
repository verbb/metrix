<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\StringHelper;
use craft\models\ReadOnlyProjectConfigData;
use craft\services\ProjectConfig;
use verbb\metrix\Metrix;
use verbb\metrix\migrations\m250823_120000_ensure_presets_in_database;
use verbb\metrix\migrations\m261225_000000_restore_misplaced_presets;
use verbb\metrix\models\Preset;
use verbb\metrix\records\Preset as PresetRecord;
use verbb\metrix\services\Presets;

// Rebuilding project config before Metrix 2.1.0 moved presets from `metrix.presets` to `metrix.metrix`. Updating has to
// put them back, or the next deploy removes them from other environments.

beforeEach(function() {
    $this->projectConfig = Craft::$app->getProjectConfig();
    $this->writeYaml = $this->projectConfig->writeYamlAutomatically;
    $this->readOnly = $this->projectConfig->readOnly;
    $this->projectConfig->writeYamlAutomatically = false;
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->configVersion = Craft::$app->getInfo()->configVersion;
    $this->presets = Metrix::$plugin->getPresets();

    // The project config listeners belong to this service instance, so clear its list instead of replacing it.
    $this->forget = fn() => (new ReflectionProperty(Presets::class, '_presets'))->setValue($this->presets, null);

    // Stands in for the YAML that Craft reads during the update.
    $this->externalConfig = new ReflectionProperty(ProjectConfig::class, '_externalConfig');
    $this->externalConfigValue = $this->externalConfig->getValue($this->projectConfig);
    $this->incoming = fn(string $schemaVersion) => $this->externalConfig->setValue($this->projectConfig, new ReadOnlyProjectConfigData([
        'plugins' => ['metrix' => ['schemaVersion' => $schemaVersion]],
    ]));
    ($this->incoming)('1.1.2');

    $suffix = bin2hex(random_bytes(4));
    $this->preset = new Preset(['name' => 'Client overview ' . $suffix, 'handle' => 'clientOverview' . $suffix]);
    expect($this->presets->savePreset($this->preset))->toBeTrue();
    $this->path = Presets::CONFIG_PRESETS_KEY . '.' . $this->preset->uid;

    // The old rebuild ran with events muted, so the database kept its presets.
    $this->setConfig = function(array $config): void {
        $this->projectConfig->muteEvents = true;

        try {
            $this->projectConfig->set('metrix', $config);
        } finally {
            $this->projectConfig->muteEvents = false;
        }

        ($this->forget)();
    };
    $this->misplace = fn() => ($this->setConfig)(['metrix' => $this->projectConfig->get(Presets::CONFIG_PRESETS_KEY)]);

    // Deploying the misplaced config removes every preset.
    $this->removeRows = function(): void {
        Craft::$app->getDb()->createCommand()->softDelete('{{%metrix_presets}}')->execute();
        ($this->forget)();
    };
    $this->liveUids = fn(): array => (new Query())->select('uid')->from('{{%metrix_presets}}')->where(['dateDeleted' => null])->column();
});

afterEach(function() {
    $this->projectConfig->muteEvents = false;
    $this->projectConfig->readOnly = false;

    // Complete the request-level config write inside the transaction to release its mutex.
    $this->projectConfig->saveModifiedConfigData();
    $this->transaction->rollBack();
    Craft::$app->getCache()->delete(ProjectConfig::STORED_CACHE_KEY);
    $this->projectConfig->reset();
    $this->externalConfig->setValue($this->projectConfig, $this->externalConfigValue);
    $this->projectConfig->writeYamlAutomatically = $this->writeYaml;
    $this->projectConfig->readOnly = $this->readOnly;
    Craft::$app->getInfo()->configVersion = $this->configVersion;
    ($this->forget)();
});

it('puts misplaced presets back, and changes nothing when it runs again', function() {
    $before = $this->projectConfig->get(Presets::CONFIG_PRESETS_KEY);
    ($this->misplace)();
    expect($this->projectConfig->get($this->path))->toBeNull();

    expect((new m261225_000000_restore_misplaced_presets())->safeUp())->toBeTrue();
    $after = $this->projectConfig->get(Presets::CONFIG_PRESETS_KEY);

    expect(array_keys($after))->toEqualCanonicalizing(array_keys($before))
        ->and($after[$this->preset->uid]['handle'])->toBe($this->preset->handle)
        ->and($this->projectConfig->get('metrix.metrix'))->toBeNull();

    expect((new m261225_000000_restore_misplaced_presets())->safeUp())->toBeTrue()
        ->and($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY))->toBe($after);
});

it('leaves a site that was never affected alone, including presets that are only in its database', function() {
    $record = new PresetRecord();
    $record->name = $record->handle = 'databaseOnly';
    $record->enabled = true;
    $record->sortOrder = 1;
    $record->widgets = [];
    $record->uid = StringHelper::UUID();
    $record->save(false);
    ($this->forget)();
    $before = $this->projectConfig->get('metrix');

    (new m261225_000000_restore_misplaced_presets())->safeUp();

    expect($this->projectConfig->get('metrix'))->toBe($before)
        ->and(($this->liveUids)())->toContain($record->uid);
});

it('changes nothing while project config is read-only', function() {
    ($this->misplace)();
    $before = $this->projectConfig->get('metrix');
    $this->projectConfig->readOnly = true;

    expect((new m261225_000000_restore_misplaced_presets())->safeUp())->toBeTrue()
        ->and($this->projectConfig->get('metrix'))->toBe($before);
});

it('leaves the presets to incoming project config that has already been updated', function() {
    ($this->misplace)();
    $before = $this->projectConfig->get('metrix');
    ($this->incoming)('1.1.3');

    (new m261225_000000_restore_misplaced_presets())->safeUp();

    expect($this->projectConfig->get('metrix'))->toBe($before);
});

it('brings back removed presets instead of creating the default ones', function() {
    $uids = array_keys($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY));
    ($this->misplace)();
    ($this->removeRows)();

    (new m250823_120000_ensure_presets_in_database())->safeUp();

    expect(($this->liveUids)())->toEqualCanonicalizing($uids)
        ->and($this->presets->getPresetByUid($this->preset->uid)?->handle)->toBe($this->preset->handle);
});

it('keeps presets that were saved or created again after the rebuild', function() {
    $stale = $this->projectConfig->get($this->path);
    $newUid = StringHelper::UUID();
    $oldUid = StringHelper::UUID();
    ($this->setConfig)([
        'metrix' => [
            $this->preset->uid => ['name' => 'Old name'] + $stale,
            $oldUid => ['name' => 'Team', 'handle' => 'team', 'enabled' => true, 'sortOrder' => 8],
        ],
        'presets' => [
            $this->preset->uid => $stale,
            $newUid => ['name' => 'Team', 'handle' => 'team', 'enabled' => true, 'sortOrder' => 9],
        ],
    ]);

    (new m261225_000000_restore_misplaced_presets())->safeUp();

    expect($this->projectConfig->get($this->path))->toBe($stale)
        ->and(array_keys($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY)))->toEqualCanonicalizing([$this->preset->uid, $newUid])
        ->and($this->projectConfig->get('metrix.metrix'))->toBeNull();
});

it('keeps a misplaced preset’s settings where they are when another preset has its name', function() {
    $uid = StringHelper::UUID();
    $misplaced = ['name' => $this->preset->name, 'handle' => 'originalHandle', 'enabled' => true, 'sortOrder' => 8];
    $presets = $this->projectConfig->get(Presets::CONFIG_PRESETS_KEY);
    ($this->setConfig)(['metrix' => [$uid => $misplaced], 'presets' => $presets]);

    // A second run has the same result.
    (new m261225_000000_restore_misplaced_presets())->safeUp();
    (new m261225_000000_restore_misplaced_presets())->safeUp();

    expect($this->projectConfig->get(Presets::CONFIG_PRESETS_KEY))->toEqual($presets)
        ->and($this->projectConfig->get('metrix.metrix'))->toEqual([$uid => $misplaced])
        ->and(($this->liveUids)())->not->toContain($uid);
});
