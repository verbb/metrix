<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\migrations\Install;
use verbb\metrix\services\Presets;

use craft\db\Query;
use craft\models\ReadOnlyProjectConfigData;
use craft\services\ProjectConfig;

beforeEach(function() {
    $this->installTransaction = Craft::$app->getDb()->beginTransaction();
    $this->installPresets = Metrix::$plugin->get('presets');
    $this->installExternalConfig = new ReflectionProperty(ProjectConfig::class, '_externalConfig');
    $this->installExternalConfigValue = $this->installExternalConfig->getValue(Craft::$app->getProjectConfig());

    // A fresh install starts with an empty presets table.
    Craft::$app->getDb()->createCommand()->delete('{{%metrix_presets}}')->execute();

    // Count bundled preset seeding instead of writing it to this environment's project config.
    $this->installSpy = new class() extends Presets {
        public int $seeded = 0;

        public function createSemanticPresets(): void
        {
            $this->seeded++;
        }
    };
    Metrix::$plugin->set('presets', $this->installSpy);
});

afterEach(function() {
    $this->installExternalConfig->setValue(Craft::$app->getProjectConfig(), $this->installExternalConfigValue);
    $this->installTransaction->rollBack();
    Metrix::$plugin->set('presets', $this->installPresets);
});

// Stands in for the YAML that Craft reads while it installs the plugin.
function installFromProjectConfig(array $incoming): void
{
    (new ReflectionProperty(ProjectConfig::class, '_externalConfig'))
        ->setValue(Craft::$app->getProjectConfig(), new ReadOnlyProjectConfigData($incoming));

    (new Install())->createDefaultData();
}

function installedPresetHandles(): array
{
    return (new Query())->select('handle')->from('{{%metrix_presets}}')->where(['dateDeleted' => null])->column();
}

it('seeds no bundled presets when project config without presets installs the plugin', function() {
    installFromProjectConfig(['plugins' => ['metrix' => ['enabled' => true]]]);

    expect($this->installSpy->seeded)->toBe(0)
        ->and(installedPresetHandles())->toBe([]);
});

it('syncs only the incoming presets when project config installs the plugin', function() {
    installFromProjectConfig([
        'plugins' => ['metrix' => ['enabled' => true]],
        'metrix' => ['presets' => ['5d1a7d4e-0f6b-4f55-9a7e-2f2d6f3e8c11' => [
            'name' => 'Team overview',
            'handle' => 'teamOverview',
            'enabled' => true,
            'sortOrder' => 1,
        ]]],
    ]);

    expect($this->installSpy->seeded)->toBe(0)
        ->and(installedPresetHandles())->toBe(['teamOverview']);
});

it('seeds the bundled presets on a first install', function() {
    installFromProjectConfig([]);

    expect($this->installSpy->seeded)->toBe(1);
});
