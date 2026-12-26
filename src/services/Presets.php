<?php
namespace verbb\metrix\services;

use verbb\metrix\Metrix;
use verbb\metrix\events\PresetEvent;
use verbb\metrix\helpers\SemanticPresets;
use verbb\metrix\models\Preset;
use verbb\metrix\records\Preset as PresetRecord;

use Craft;
use craft\base\Field;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\errors\MissingComponentException;
use craft\events\ConfigEvent;
use craft\helpers\ArrayHelper;
use craft\helpers\Component as ComponentHelper;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\ProjectConfig as ProjectConfigHelper;
use craft\helpers\StringHelper;

use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\base\UnknownPropertyException;
use yii\db\ActiveRecord;
use yii\db\Exception;

use Throwable;

class Presets extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_SAVE_PRESET = 'beforeSavePreset';
    public const EVENT_AFTER_SAVE_PRESET = 'afterSavePreset';
    public const EVENT_BEFORE_DELETE_PRESET = 'beforeDeletePreset';
    public const EVENT_BEFORE_APPLY_PRESET_DELETE = 'beforeApplyPresetDelete';
    public const EVENT_AFTER_DELETE_PRESET = 'afterDeletePreset';
    public const CONFIG_PRESETS_KEY = 'metrix.presets';


    // Properties
    // =========================================================================

    private ?MemoizableArray $_presets = null;


    // Public Methods
    // =========================================================================

    public function getAllPresets(): array
    {
        return $this->_presets()->all();
    }

    public function getAllEnabledPresets(): array
    {
        return ArrayHelper::where($this->getAllPresets(), 'enabled', true);
    }

    public function getPresetById(int $presetId): ?Preset
    {
        return ArrayHelper::firstWhere($this->getAllPresets(), 'id', $presetId);
    }

    public function getPresetByUid(string $presetUid): ?Preset
    {
        return ArrayHelper::firstWhere($this->getAllPresets(), 'uid', $presetUid);
    }

    public function getPresetByHandle(string $handle): ?Preset
    {
        return ArrayHelper::firstWhere($this->getAllPresets(), 'handle', $handle, true);
    }

    public function createPresetConfig(Preset $preset): array
    {
        return [
            'name' => $preset->name,
            'handle' => $preset->handle,
            'enabled' => $preset->enabled,
            'sortOrder' => (int)$preset->sortOrder,
            'widgets' => $preset->getSerializedWidgets(),
        ];
    }

    /**
     * Ensures preset rows exist in the database.
     *
     * Presets are authored in project config and synced via listeners. During install, or after
     * a table rebuild, project config can already contain presets while the table is empty.
     */
    public function ensurePresetsInDatabase(): void
    {
        if (!Craft::$app->getDb()->tableExists('{{%metrix_presets}}')) {
            return;
        }

        if ($this->_hasPresetRecords()) {
            return;
        }

        $configPresets = Craft::$app->getProjectConfig()->get(self::CONFIG_PRESETS_KEY, true) ?? [];

        foreach ($configPresets as $uid => $data) {
            $event = new ConfigEvent([
                'path' => self::CONFIG_PRESETS_KEY . '.' . $uid,
                'newValue' => $data,
            ]);
            $event->tokenMatches = [$uid];

            $this->handleChangedPreset($event);
        }
    }

    /**
     * Puts back presets that rebuilding project config before Metrix 2.1.0 moved to `metrix.metrix`.
     *
     * Nothing reads them there, so deploying that config removes the presets from other environments. Presets that are
     * only in the database, with nothing under `metrix.metrix`, weren't moved by a rebuild and are left alone.
     */
    public function restoreMisplacedPresets(): void
    {
        $projectConfig = Craft::$app->getProjectConfig();
        $misplacedPresets = $projectConfig->get('metrix.metrix');

        // While project config is read-only, the presets come back with the next deploy from an updated environment.
        if (!$misplacedPresets || $projectConfig->readOnly) {
            return;
        }

        // Incoming project config that has already been through this update has the right presets, and Craft applies it
        // after the migrations.
        if (version_compare($projectConfig->get('plugins.metrix.schemaVersion', true) ?? '0', '1.1.3', '>=')) {
            return;
        }

        $presets = $projectConfig->get(self::CONFIG_PRESETS_KEY) ?? [];
        $handles = array_column($presets, 'handle');
        $names = array_column($presets, 'name');
        $unrestoredPresets = [];

        foreach ($misplacedPresets as $uid => $data) {
            // A preset saved since the rebuild is already back in the right place, with newer settings.
            if (isset($presets[$uid])) {
                continue;
            }

            if ($preset = $this->getPresetByUid($uid)) {
                // The old rebuild could also leave a widget's source out, so prefer what the database has.
                $data = $this->createPresetConfig($preset);
            } elseif (in_array($data['handle'], $handles, true)) {
                // The preset was removed here, and another one has been created with its handle since.
                continue;
            } elseif (in_array($data['name'], $names, true)) {
                // Two presets can't share a name, so keep this one's settings where they are rather than lose them.
                Metrix::warning('The “{name}” preset ({uid}) couldn’t be restored, because another preset has its name. Its settings are still under “metrix.metrix” in project config.', [
                    'name' => $data['name'],
                    'uid' => $uid,
                ]);
                $unrestoredPresets[$uid] = $data;

                continue;
            }

            $projectConfig->set(self::CONFIG_PRESETS_KEY . '.' . $uid, $data, "Restore the “{$data['handle']}” preset");
        }

        $projectConfig->set('metrix.metrix', $unrestoredPresets ?: null, 'Remove misplaced presets');
    }

    public function ensureDefaultPresets(): void
    {
        $this->ensurePresetsInDatabase();

        if ($this->_hasPresetRecords()) {
            return;
        }

        $this->createSemanticPresets();
    }

    public function createSemanticPresets(): void
    {
        foreach (SemanticPresets::getDefinitions() as $handle => $definition) {
            $preset = new Preset([
                'name' => $definition['name'],
                'handle' => $handle,
                'enabled' => true,
                'sortOrder' => $definition['sortOrder'],
                'widgets' => $definition['widgets'],
            ]);

            $this->savePreset($preset);
        }
    }

    /**
     * @deprecated Use {@see createSemanticPresets()}.
     */
    public function createDefaultPreset(): void
    {
        $this->createSemanticPresets();
    }

    public function savePreset(Preset $preset, bool $runValidation = true): bool
    {
        $isNewPreset = $preset->getIsNew();

        // Fire a 'beforeSavePreset' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_PRESET)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_PRESET, new PresetEvent([
                'preset' => $preset,
                'isNew' => $isNewPreset,
            ]));
        }

        if (!$preset->beforeSave($isNewPreset)) {
            return false;
        }

        if ($runValidation && !$preset->validate()) {
            Metrix::info('Preset not saved due to validation error.');

            return false;
        }

        if ($isNewPreset) {
            $preset->uid = StringHelper::UUID();

            $preset->sortOrder = (new Query())
                    ->from(['{{%metrix_presets}}'])
                    ->max('[[sortOrder]]') + 1;
        } elseif (!$preset->uid) {
            $preset->uid = Db::uidById('{{%metrix_presets}}', $preset->id);
        }

        $configPath = self::CONFIG_PRESETS_KEY . '.' . $preset->uid;
        $configData = $this->createPresetConfig($preset);
        Craft::$app->getProjectConfig()->set($configPath, $configData, "Save the “{$preset->handle}” preset");

        if ($isNewPreset) {
            $preset->id = Db::idByUid('{{%metrix_presets}}', $preset->uid);
        }

        return true;
    }

    public function handleChangedPreset(ConfigEvent $event): void
    {
        $presetUid = $event->tokenMatches[0];
        $data = $event->newValue;

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            // Older deleted rows still reserve unique names and handles.
            $trashed = PresetRecord::findWithTrashed()
                ->where(['not', ['dateDeleted' => null]])
                ->andWhere(['or', ['name' => $data['name']], ['handle' => $data['handle']]])
                ->andWhere(['not', ['uid' => $presetUid]])
                ->all();

            foreach ($trashed as $record) {
                $this->_releaseDeletedIdentity($record);
            }

            $presetRecord = $this->_getPresetRecord($presetUid, true);
            $isNewPreset = $presetRecord->getIsNewRecord();

            $presetRecord->name = $data['name'];
            $presetRecord->handle = $data['handle'];
            $presetRecord->enabled = $data['enabled'];
            $presetRecord->sortOrder = $data['sortOrder'];
            // Project config omits empty arrays, so presets with no widgets won't include this key.
            $presetRecord->widgets = $data['widgets'] ?? [];
            $presetRecord->uid = $presetUid;

            // Save the preset
            if ($wasTrashed = (bool)$presetRecord->dateDeleted) {
                $presetRecord->restore();
            } else {
                $presetRecord->save(false);
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_presets = null;

        $preset = $this->getPresetById($presetRecord->id);
        $preset->afterSave($isNewPreset);

        // Fire an 'afterSavePreset' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_PRESET)) {
            $this->trigger(self::EVENT_AFTER_SAVE_PRESET, new PresetEvent([
                'preset' => $this->getPresetById($presetRecord->id),
                'isNew' => $isNewPreset,
            ]));
        }
    }

    public function reorderPresets(array $presetIds): bool
    {
        $projectConfig = Craft::$app->getProjectConfig();

        $uidsByIds = Db::uidsByIds('{{%metrix_presets}}', $presetIds);

        foreach ($presetIds as $presetOrder => $presetId) {
            if (!empty($uidsByIds[$presetId])) {
                $presetUid = $uidsByIds[$presetId];

                if ($this->_isInProjectConfig($presetUid)) {
                    $projectConfig->set(self::CONFIG_PRESETS_KEY . '.' . $presetUid . '.sortOrder', $presetOrder + 1, "Reorder presets");
                } else {
                    Db::update('{{%metrix_presets}}', ['sortOrder' => $presetOrder + 1], ['uid' => $presetUid]);
                    $this->_presets = null;
                }
            }
        }

        return true;
    }

    public function deletePresetById(int $presetId): bool
    {
        $preset = $this->getPresetById($presetId);

        if (!$preset) {
            return false;
        }

        return $this->deletePreset($preset);
    }

    public function deletePreset(Preset $preset): bool
    {
        // Fire a 'beforeDeletePreset' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_PRESET)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_PRESET, new PresetEvent([
                'preset' => $preset,
            ]));
        }

        if (!$preset->beforeDelete()) {
            return false;
        }

        $configPath = self::CONFIG_PRESETS_KEY . '.' . $preset->uid;

        if ($this->_isInProjectConfig($preset->uid)) {
            Craft::$app->getProjectConfig()->remove($configPath, "Delete the “{$preset->handle}” preset");
        } else {
            // Craft fires no event for removing something project config doesn't have, so delete the row directly.
            $this->handleDeletedPreset(new ConfigEvent([
                'path' => $configPath,
                'tokenMatches' => [$preset->uid],
            ]));
        }

        return true;
    }

    public function handleDeletedPreset(ConfigEvent $event): void
    {
        $uid = $event->tokenMatches[0];
        $presetRecord = $this->_getPresetRecord($uid);

        if ($presetRecord->getIsNewRecord()) {
            return;
        }

        $preset = $this->getPresetById($presetRecord->id);

        // Fire a 'beforeApplyPresetDelete' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_APPLY_PRESET_DELETE)) {
            $this->trigger(self::EVENT_BEFORE_APPLY_PRESET_DELETE, new PresetEvent([
                'preset' => $preset,
            ]));
        }

        $db = Craft::$app->getDb();
        $transaction = $db->beginTransaction();

        try {
            $preset->beforeApplyDelete();

            $this->_releaseDeletedIdentity($presetRecord);

            // Delete the preset
            $db->createCommand()
                ->softDelete('{{%metrix_presets}}', ['id' => $presetRecord->id])
                ->execute();

            $preset->afterDelete();

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_presets = null;

        // Fire an 'afterDeletePreset' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_PRESET)) {
            $this->trigger(self::EVENT_AFTER_DELETE_PRESET, new PresetEvent([
                'preset' => $preset,
            ]));
        }
    }

    // Private Methods
    // =========================================================================

    /**
     * Installs from before 2.4.0 can have presets in the database that project config never had.
     */
    private function _isInProjectConfig(string $presetUid): bool
    {
        return Craft::$app->getProjectConfig()->get(self::CONFIG_PRESETS_KEY . '.' . $presetUid) !== null;
    }

    private function _releaseDeletedIdentity(PresetRecord $record): void
    {
        // Project config restores the original identity by UID when needed.
        $record->name = $record->handle = '__deleted__' . $record->uid;
        $record->save(false);
    }

    private function _presets(): MemoizableArray
    {
        if (!isset($this->_presets)) {
            $presets = [];

            foreach ($this->_createPresetQuery()->all() as $result) {
                $presets[] = new Preset($result);
            }

            $this->_presets = new MemoizableArray($presets);
        }

        return $this->_presets;
    }

    private function _createPresetQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'name',
                'handle',
                'enabled',
                'sortOrder',
                'widgets',
                'dateCreated',
                'dateUpdated',
                'uid',
            ])
            ->from(['{{%metrix_presets}}'])
            ->where(['dateDeleted' => null])
            ->orderBy(['sortOrder' => SORT_ASC]);
    }

    private function _getPresetRecord(string $uid, bool $withTrashed = false): PresetRecord
    {
        $query = $withTrashed ? PresetRecord::findWithTrashed() : PresetRecord::find();
        $query->andWhere(['uid' => $uid]);

        return $query->one() ?? new PresetRecord();
    }

    private function _hasPresetRecords(): bool
    {
        return (new Query())
            ->from(['{{%metrix_presets}}'])
            ->where(['dateDeleted' => null])
            ->exists();
    }
}
