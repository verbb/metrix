<?php

declare(strict_types=1);

use craft\db\Query;
use verbb\metrix\Metrix;
use verbb\metrix\models\Preset;

const PRESET_RENAME_LOW_UID = '11111111-1111-4111-8111-111111111111';
const PRESET_RENAME_HIGH_UID = 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee';

beforeEach(function() {
    $this->renameTransaction = Craft::$app->getDb()->beginTransaction();
    $this->renameConfigVersion = Craft::$app->getInfo()->configVersion;
});

afterEach(function() {
    $projectConfig = Craft::$app->getProjectConfig();

    // Complete the request-level config write inside the transaction to release its mutex.
    $projectConfig->saveModifiedConfigData();
    $this->renameTransaction->rollBack();
    $projectConfig->reset();
    Craft::$app->getInfo()->configVersion = $this->renameConfigVersion;
});

/**
 * Rename Alpha away and give its old name and handle to Beta through two CP saves, then apply that config to an
 * environment still on the original names, as `craft up` does. Craft applies changed presets in UID order.
 */
function presetRenameApply(string $alphaUid, string $betaUid): array
{
    $projectConfig = Craft::$app->getProjectConfig();
    $presets = Metrix::$plugin->getPresets();
    $alpha = ['name' => 'Rename Alpha', 'handle' => 'renameAlpha', 'enabled' => true, 'sortOrder' => 90];
    $beta = ['name' => 'Rename Beta', 'handle' => 'renameBeta', 'enabled' => true, 'sortOrder' => 91];

    $projectConfig->set("metrix.presets.$alphaUid", $alpha);
    $projectConfig->set("metrix.presets.$betaUid", $beta);

    $renamedAway = $presets->getPresetByUid($alphaUid);
    $renamedAway->name = 'Rename Alpha (legacy)';
    $renamedAway->handle = 'renameAlphaLegacy';
    expect($presets->savePreset($renamedAway))->toBeTrue();

    $taker = $presets->getPresetByUid($betaUid);
    $taker->name = 'Rename Alpha';
    $taker->handle = 'renameAlpha';
    expect($presets->savePreset($taker))->toBeTrue();

    $incoming = $projectConfig->get();

    // Put this environment back on the original names, in an order that never collides.
    $projectConfig->set("metrix.presets.$betaUid", $beta);
    $projectConfig->set("metrix.presets.$alphaUid", $alpha);

    $projectConfig->applyConfigChanges($incoming);

    return (new Query())
        ->select(['handle', 'name'])
        ->from('{{%metrix_presets}}')
        ->where(['uid' => $alphaUid])
        ->orWhere(['uid' => $betaUid])
        ->orderBy(['sortOrder' => SORT_ASC])
        ->pairs();
}

it('applies a preset name handed to another preset whatever the UID order', function(string $alphaUid, string $betaUid) {
    expect(presetRenameApply($alphaUid, $betaUid))->toBe([
        'renameAlphaLegacy' => 'Rename Alpha (legacy)',
        'renameAlpha' => 'Rename Alpha',
    ]);
})->with([
    'renamed preset first' => [PRESET_RENAME_LOW_UID, PRESET_RENAME_HIGH_UID],
    'taking preset first' => [PRESET_RENAME_HIGH_UID, PRESET_RENAME_LOW_UID],
]);

it('still rejects a CP save that reuses a live preset name or handle', function(string $attribute) {
    presetRenameApply(PRESET_RENAME_HIGH_UID, PRESET_RENAME_LOW_UID);

    $preset = new Preset(['name' => 'Rename Gamma', 'handle' => 'renameGamma']);
    $preset->$attribute = $attribute === 'name' ? 'Rename Alpha' : 'renameAlpha';

    expect(Metrix::$plugin->getPresets()->savePreset($preset))->toBeFalse()
        ->and($preset->hasErrors($attribute))->toBeTrue();
})->with(['name', 'handle']);
