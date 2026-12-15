<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\migrations\Install;
use verbb\metrix\models\Preset;
use verbb\metrix\services\Presets;
use verbb\metrix\widgets\MissingWidget;

use craft\events\PluginEvent;
use craft\models\ReadOnlyProjectConfigData;
use craft\services\Plugins;
use craft\services\ProjectConfig;

beforeEach(function() {
    $this->presetTypesTransaction = Craft::$app->getDb()->beginTransaction();
    $this->presetTypesPresets = Metrix::$plugin->get('presets');
    $this->presetTypesExternalConfig = new ReflectionProperty(ProjectConfig::class, '_externalConfig');
    $this->presetTypesExternalConfigValue = $this->presetTypesExternalConfig->getValue(Craft::$app->getProjectConfig());
    $this->presetTypesPluginInfo = new ReflectionProperty(Plugins::class, '_storedPluginInfo');

    Craft::$app->getPlugins()->getStoredPluginInfo('metrix');
    $this->presetTypesPluginInfoValue = $this->presetTypesPluginInfo->getValue(Craft::$app->getPlugins());

    // A fresh install starts with an empty presets table and no incoming project config.
    Craft::$app->getDb()->createCommand()->delete('{{%metrix_presets}}')->execute();
    $this->presetTypesExternalConfig->setValue(Craft::$app->getProjectConfig(), new ReadOnlyProjectConfigData([]));

    // Record the project config each bundled preset would write, instead of writing it to this environment.
    $this->presetTypesSpy = new class() extends Presets {
        public array $saved = [];

        public function savePreset(Preset $preset, bool $runValidation = true): bool
        {
            $this->saved[$preset->handle] = $this->createPresetConfig($preset);

            return true;
        }
    };
    Metrix::$plugin->set('presets', $this->presetTypesSpy);
});

afterEach(function() {
    $this->presetTypesPluginInfo->setValue(Craft::$app->getPlugins(), $this->presetTypesPluginInfoValue);
    $this->presetTypesExternalConfig->setValue(Craft::$app->getProjectConfig(), $this->presetTypesExternalConfigValue);
    $this->presetTypesTransaction->rollBack();
    Metrix::$plugin->set('presets', $this->presetTypesPresets);
});

// Craft runs the install migration before it registers the plugin, so Metrix counts as not installed until the
// after-install event fires.
function presetTypesInstallMetrix(object $test): void
{
    $plugins = Craft::$app->getPlugins();
    $info = $test->presetTypesPluginInfoValue;
    unset($info['metrix']);
    $test->presetTypesPluginInfo->setValue($plugins, $info);

    (new Install())->createDefaultData();

    $test->presetTypesPluginInfo->setValue($plugins, $test->presetTypesPluginInfoValue);
    $plugins->trigger(Plugins::EVENT_AFTER_INSTALL_PLUGIN, new PluginEvent(['plugin' => Metrix::$plugin]));
}

it('writes the bundled presets to project config with their real widget types on a fresh install', function() {
    presetTypesInstallMetrix($this);

    $saved = $this->presetTypesSpy->saved;
    $widgets = array_merge(...array_column($saved, 'widgets'));

    expect(array_keys($saved))->toBe(['websiteOverview', 'contentPerformance', 'acquisition', 'realtime'])
        ->and($widgets)->not->toBeEmpty();

    foreach ($widgets as $widget) {
        expect($widget['type'])->not->toBe(MissingWidget::class)
            ->and($widget['type'])->toStartWith('verbb\\metrix\\widgets\\')
            ->and($widget)->not->toHaveKey('expectedType')
            ->and($widget)->not->toHaveKey('errorMessage');
    }
});

it('writes the same preset config on a fresh install as a later save or rebuild', function() {
    presetTypesInstallMetrix($this);

    foreach ($this->presetTypesSpy->saved as $config) {
        expect($this->presetTypesSpy->createPresetConfig(new Preset($config)))->toBe($config);
    }
});

it('creates the bundled presets only once when Metrix finishes installing', function() {
    presetTypesInstallMetrix($this);
    $this->presetTypesSpy->saved = [];

    Craft::$app->getPlugins()->trigger(Plugins::EVENT_AFTER_INSTALL_PLUGIN, new PluginEvent(['plugin' => Metrix::$plugin]));

    expect($this->presetTypesSpy->saved)->toBe([]);
});
