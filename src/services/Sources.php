<?php
namespace verbb\metrix\services;

use verbb\metrix\Metrix;

use verbb\metrix\sources as sourceTypes;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\events\SourceEvent;
use verbb\metrix\records\Source as SourceRecord;

use Craft;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\errors\MissingComponentException;
use craft\events\RegisterComponentTypesEvent;
use craft\helpers\ArrayHelper;
use craft\helpers\Component as ComponentHelper;
use craft\helpers\Json;

use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\caching\TagDependency;

use Exception;
use Throwable;

class Sources extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_REGISTER_SOURCE_TYPES = 'registerSourceTypes';
    public const EVENT_BEFORE_SAVE_SOURCE = 'beforeSaveSource';
    public const EVENT_AFTER_SAVE_SOURCE = 'afterSaveSource';
    public const EVENT_BEFORE_DELETE_SOURCE = 'beforeDeleteSource';
    public const EVENT_AFTER_DELETE_SOURCE = 'afterDeleteSource';

    private const RESERVED_SOURCE_SETTING_KEYS = [
        '__class',
        'authorizationOptions',
        'cache',
        'enabled',
        'handle',
        'id',
        'name',
        'scopes',
        'settings',
        'sortOrder',
        'type',
        'uid',
    ];


    // Properties
    // =========================================================================

    private ?MemoizableArray $_sources = null;
    private ?array $_overrides = null;


    // Public Methods
    // =========================================================================

    public function getAllSourceTypes(): array
    {
        $sourceTypes = [
            sourceTypes\Cloudflare::class,
            sourceTypes\Fathom::class,
            sourceTypes\GoatCounter::class,
            sourceTypes\GoogleAnalytics::class,
            sourceTypes\Matomo::class,
            sourceTypes\MixPanel::class,
            sourceTypes\Pirsch::class,
            sourceTypes\Plausible::class,
            sourceTypes\SimpleAnalytics::class,
            sourceTypes\Umami::class,
        ];

        $event = new RegisterComponentTypesEvent([
            'types' => $sourceTypes,
        ]);

        $this->trigger(self::EVENT_REGISTER_SOURCE_TYPES, $event);

        return $event->types;
    }

    public function createSource(mixed $config, bool $applyOverrides = true): SourceInterface
    {
        $handle = $config['handle'] ?? null;
        $settings = $config['settings'] ?? [];

        if (is_string($settings)) {
            $decodedSettings = Json::decode($settings);

            if (is_array($decodedSettings)) {
                $settings = $decodedSettings;
            }
        }

        if (is_array($settings)) {
            // Stored and posted provider settings cannot replace base source state.
            $settings = array_diff_key($settings, array_flip(self::RESERVED_SOURCE_SETTING_KEYS));
        }

        // Trusted config settings can override source settings and OAuth options.
        if ($applyOverrides && $handle && is_array($settings)) {
            $configOverrides = $this->getSourceOverrides($handle);

            if ($configOverrides) {
                $settings = array_merge($settings, $configOverrides);
            }
        }

        if (is_array($settings)) {
            $config['settings'] = $settings;
        }

        try {
            return ComponentHelper::createComponent($config, SourceInterface::class);
        } catch (MissingComponentException|InvalidConfigException $e) {
            $config['errorMessage'] = $e->getMessage();
            $config['expectedType'] = $config['type'];
            unset($config['type']);

            return new sourceTypes\MissingSource($config);
        }
    }

    public function clearCachedSources(): void
    {
        $this->_sources = null;
    }

    public function getAllSources(): array
    {
        return $this->_sources()->all();
    }

    public function getAllEnabledSources(): array
    {
        return $this->_sources()->where('enabled', true)->all();
    }

    public function getAllConfiguredSources(): array
    {
        $sources = [];

        foreach ($this->getAllEnabledSources() as $source) {
            if ($source->isConfigured()) {
                $sources[] = $source;
            }
        }

        return $sources;
    }

    public function getAllSourcesByParams(array $params): array
    {
        $limit = ArrayHelper::remove($params, 'limit');

        $query = $this->_createSourceQuery()->where($params)->limit($limit)->all();

        return array_map(function($result) {
            return $this->createSource($result);
        }, $query);
    }

    public function getSourceById(int $id, bool $enabledOnly = false, bool $connectedOnly = false): ?SourceInterface
    {
        $source = $this->_sources()->firstWhere('id', $id);

        if ($source && (($enabledOnly && !$source->enabled) || ($connectedOnly && !$source->isConnected()))) {
            return null;
        }

        return $source;
    }

    /**
     * Returns the database representation without config/metrix.php overrides.
     */
    public function getStoredSourceById(int $id): ?SourceInterface
    {
        $result = $this->_createSourceQuery()
            ->where(['id' => $id])
            ->one();

        return $result ? $this->createSource($result, false) : null;
    }

    public function getSourceByHandle(string $handle, bool $enabledOnly = false, bool $connectedOnly = false): ?SourceInterface
    {
        $source = $this->_sources()->firstWhere('handle', $handle, true);

        if ($source && (($enabledOnly && !$source->enabled) || ($connectedOnly && !$source->isConnected()))) {
            return null;
        }

        return $source;
    }

    public function getSourceByParams(array $params): ?SourceInterface
    {
        $params['limit'] = 1;

        return $this->getAllSourcesByParams($params)[0] ?? null;
    }

    public function saveSource(SourceInterface $source, bool $runValidation = true, ?array $settingsForPersistence = null): bool
    {
        $isNewSource = !$source->id;

        // Fire a 'beforeSaveSource' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_SOURCE)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_SOURCE, new SourceEvent([
                'source' => $source,
                'isNew' => $isNewSource,
            ]));
        }

        if ($runValidation && !$source->validate()) {
            Craft::info('Source not saved due to validation error.', __METHOD__);

            return false;
        }

        $sourceRecord = $this->_getSourceRecordById($source->id);

        // Config owns its overridden keys. Keep their underlying database values
        // (or no value for new sources) instead of serialising the effective model.
        $settings = $this->_settingsForPersistence(
            $source,
            $sourceRecord,
            $settingsForPersistence ?? $source->settings,
        );

        $type = $this->_storedType($source);

        if (!$isNewSource && ($sourceRecord->type !== $type || Json::decodeIfJson($sourceRecord->settings) != $settings)) {
            // Tokens, connection status and option lists belong to the saved provider configuration.
            $source->cache = [];
            $sourceRecord->cache = Json::encode([]);
        }

        $sourceRecord->name = $source->name;
        $sourceRecord->handle = $source->handle;
        $sourceRecord->enabled = $source->enabled;
        $sourceRecord->type = $type;
        $sourceRecord->settings = $settings;

        if ($isNewSource) {
            $maxSortOrder = (new Query())
                ->from(['{{%metrix_sources}}'])
                ->max('[[sortOrder]]');

            $sourceRecord->sortOrder = $maxSortOrder ? $maxSortOrder + 1 : 1;
        }

        $sourceRecord->save(false);

        if (!$source->id) {
            $source->id = $sourceRecord->id;
        }

        $this->_sources = null;
        Metrix::$plugin->getWidgets()->clearCachedWidgets();

        // Settings/token changes can leave stale widget payloads under old keys.
        $this->invalidateWidgetDataCache($source);

        // Fire an 'afterSaveSource' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_SOURCE)) {
            $this->trigger(self::EVENT_AFTER_SAVE_SOURCE, new SourceEvent([
                'source' => $source,
                'isNew' => $isNewSource,
            ]));
        }

        return true;
    }

    public function reorderSources(array $sourceIds): bool
    {
        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            foreach ($sourceIds as $sourceOrder => $sourceId) {
                $sourceRecord = $this->_getSourceRecordById($sourceId);
                $sourceRecord->sortOrder = $sourceOrder + 1;
                $sourceRecord->save();
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        $this->_sources = null;

        return true;
    }

    public function getSourceOverrides(string $handle): array
    {
        if ($this->_overrides === null) {
            $this->_overrides = Craft::$app->getConfig()->getConfigFromFile('metrix');
        }

        return $this->_overrides['sources'][$handle] ?? [];
    }

    public function deleteSourceById(int $sourceId): bool
    {
        $source = $this->getSourceById($sourceId);

        if (!$source) {
            return false;
        }

        return $this->deleteSource($source);
    }

    public function deleteSource(SourceInterface $source): bool
    {
        // Fire a 'beforeDeleteSource' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_SOURCE)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_SOURCE, new SourceEvent([
                'source' => $source,
            ]));
        }

        Craft::$app->getDb()->createCommand()
            ->delete('{{%metrix_sources}}', ['id' => $source->id])
            ->execute();

        $this->_sources = null;
        Metrix::$plugin->getWidgets()->clearCachedWidgets();
        $this->invalidateWidgetDataCache($source);

        // Fire an 'afterDeleteSource' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_SOURCE)) {
            $this->trigger(self::EVENT_AFTER_DELETE_SOURCE, new SourceEvent([
                'source' => $source,
            ]));
        }

        return true;
    }

    /**
     * Bust tagged widget-data cache entries for a source (or all Metrix tags).
     */
    public function invalidateWidgetDataCache(?SourceInterface $source = null): void
    {
        $tags = $source
            ? array_values(array_filter([
                $source->handle ? 'metrix.source.' . $source->handle : null,
                $source->id ? 'metrix.source.id.' . $source->id : null,
            ]))
            : ['metrix'];

        if ($tags === []) {
            $tags = ['metrix'];
        }

        TagDependency::invalidate(Craft::$app->getCache(), $tags);
    }


    // Private Methods
    // =========================================================================

    private function _settingsForPersistence(SourceInterface $source, SourceRecord $sourceRecord, array $settings): array
    {
        $handles = array_values(array_unique(array_filter(
            [$sourceRecord->handle, $source->handle],
            static fn($handle): bool => is_string($handle) && $handle !== '',
        )));
        $overrideKeys = [];

        foreach ($handles as $handle) {
            $overrideKeys = array_merge($overrideKeys, array_keys($this->getSourceOverrides($handle)));
        }

        if ($overrideKeys === []) {
            return $settings;
        }

        $storedSettings = Json::decodeIfJson($sourceRecord->settings);

        if (!is_array($storedSettings)) {
            $storedSettings = [];
        }

        $sameProvider = !$sourceRecord->type || $sourceRecord->type === $this->_storedType($source);

        foreach (array_unique($overrideKeys) as $attribute) {
            if ($sameProvider && array_key_exists($attribute, $storedSettings)) {
                $settings[$attribute] = $storedSettings[$attribute];
            } else {
                unset($settings[$attribute]);
            }
        }

        return $settings;
    }

    /**
     * A source whose provider class is missing is stored under the class it expects, so it loads as that provider
     * again once the class is available.
     */
    private function _storedType(SourceInterface $source): string
    {
        return $source instanceof sourceTypes\MissingSource ? $source->expectedType : get_class($source);
    }

    private function _sources(): MemoizableArray
    {
        if (!isset($this->_sources)) {
            $sources = [];

            foreach ($this->_createSourceQuery()->all() as $result) {
                $sources[] = $this->createSource($result);
            }

            $this->_sources = new MemoizableArray($sources);
        }

        return $this->_sources;
    }

    private function _createSourceQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'name',
                'handle',
                'enabled',
                'type',
                'settings',
                'sortOrder',
                'cache',
                'dateCreated',
                'dateUpdated',
                'uid',
            ])
            ->from(['{{%metrix_sources}}'])
            ->orderBy(['sortOrder' => SORT_ASC]);
    }

    private function _getSourceRecordById(?int $sourceId = null): ?SourceRecord
    {
        if ($sourceId !== null) {
            $sourceRecord = SourceRecord::findOne(['id' => $sourceId]);

            if (!$sourceRecord) {
                throw new Exception(Craft::t('metrix', 'No source exists with the ID “{id}”.', ['id' => $sourceId]));
            }
        } else {
            $sourceRecord = new SourceRecord();
        }

        return $sourceRecord;
    }

}
