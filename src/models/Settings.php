<?php
namespace verbb\metrix\models;

use verbb\metrix\Metrix;
use verbb\metrix\base\Widget;
use verbb\metrix\base\WidgetInterface;
use verbb\metrix\helpers\Options;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\widgets\Line;

use Craft;
use craft\base\Model;
use craft\helpers\ArrayHelper;
use craft\helpers\DateTimeHelper;
use craft\helpers\Html;
use craft\helpers\StringHelper;

use yii\base\InvalidConfigException;

use DateInterval;
use Exception;

class Settings extends Model
{
    // Properties
    // =========================================================================

    public string $pluginName = 'Metrix';
    public bool $hasCpSection = true;
    public bool $enableCache = true;
    public string $cacheDuration = 'PT10M';
    public int|string|null $realtimeInterval = 10;
    public array $defaultWidgetConfig = [];
    public array|string $enabledWidgetTypes = '*';
    public array $enabledPeriods = []; // Set via config
    public array $periodSettings = [];
    public array $allowedPrivateProviderHosts = []; // Set via config


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        if (!$this->defaultWidgetConfig) {
            $this->defaultWidgetConfig = $this->getResolvedDefaultWidgetConfig();
        }

        parent::init();
    }

    public function getWidgetTypeOptions(): array
    {
        return Options::getWidgetTypeOptions();
    }

    /**
     * The widget types for the Enabled Widget Types setting, including enabled ones that aren't registered right now.
     * Without them, saving the page for another reason would turn those types off.
     */
    public function getEnabledWidgetTypeSettingsOptions(): array
    {
        $enabledTypes = is_array($this->enabledWidgetTypes) ? $this->enabledWidgetTypes : [];

        return $this->_addUnavailableOptions($this->getWidgetTypeOptions(), $enabledTypes, 'enabledWidgetTypes');
    }

    public function getDefaultWidgetTypeSettingsOptions(): array
    {
        return $this->_addUnavailableOptions($this->getWidgetTypeOptions(), [$this->defaultWidgetConfig['type'] ?? null], 'defaultWidgetConfig');
    }

    public function getDefaultWidgetPeriodSettingsOptions(): array
    {
        return $this->_addUnavailableOptions($this->getWidgetPeriodOptions(), [$this->defaultWidgetConfig['period'] ?? null], 'defaultWidgetConfig');
    }

    public function getEnabledWidgetTypes(): array
    {
        if ($this->enabledWidgetTypes === '*') {
            return Metrix::$plugin->getWidgets()->getAllWidgetTypes();
        }

        if (is_array($this->enabledWidgetTypes)) {
            $registeredTypes = Metrix::$plugin->getWidgets()->getAllWidgetTypes();

            // The saved list can outlive a custom widget's plugin or module, or name a mistyped class in the config
            // file. Skip anything that isn't a loadable, registered widget class, as saved widgets of that type
            // already load as missing widgets.
            return array_values(array_filter($this->enabledWidgetTypes, fn($type) => is_string($type)
                && in_array($type, $registeredTypes, true)
                && is_subclass_of($type, WidgetInterface::class)));
        }

        return Metrix::$plugin->getWidgets()->getAllWidgetTypes();
    }

    public function getWidgetPeriodOptions(): array
    {
        return Options::getPeriodOptions();
    }

    public function getWidgetWidthOptions(): array
    {
        return Options::getWidthOptions();
    }

    /**
     * The rows for the Enabled Periods setting. `$includeUnavailable` adds the enabled periods that aren't registered
     * right now, which only the settings page can use, as their classes may not exist.
     */
    public function getPeriodSettingsRows(bool $includeUnavailable = false): array
    {
        $rows = [];

        $periodSettings = $this->periodSettings;

        // Check for config file-specific values, which are defined in a more DX-friendly format
        // but needs to be normalized as if we've saved it through the table UI.
        if ($this->enabledPeriods) {
            $periodSettings = [];

            foreach ($this->enabledPeriods as $groupKey => $group) {
                foreach ($group as $period) {
                    $periodSettings[$period] = [
                        'id' => $period,
                        'enabled' => true,
                    ];
                }

                if ($groupKey < (count($this->enabledPeriods) - 1)) {
                    $periodSettings['divider' . $groupKey] = [
                        'id' => 'divider' . $groupKey,
                        'enabled' => true,
                    ];
                }
            }
        }

        $types = Metrix::$plugin->getPeriods()->getGroupedPeriodTypes();
        $values = $periodSettings ? ArrayHelper::index($periodSettings, 'id') : null;

        foreach ($types as $groupKey => $group) {
            foreach ($group as $period) {
                $isEnabled = true;

                if (is_array($values)) {
                    $isEnabled = $values[$period]['enabled'] ?? null;
                }

                $rows[] = [
                    'id' => $period,
                    'type' => $period::displayName(),
                    'enabled' => $isEnabled,
                ];
            }

            $isEnabled = true;

            if (is_array($values)) {
                $isEnabled = $values['divider' . $groupKey]['enabled'] ?? null;
            }

            if ($groupKey < (count($types) - 1)) {
                $rows[] = [
                    'id' => 'divider' . $groupKey,
                    'type' => [
                        'value' => '',
                        'class' => 'is-divider',
                    ],
                    'enabled' => $isEnabled,
                ];
            }
        }

        // The config file can define more groups than the built-in ones, so add the dividers that have no row yet.
        // Otherwise the groups past the last built-in divider merge into one.
        if ($this->enabledPeriods) {
            $rowIds = array_column($rows, 'id');

            foreach (array_column($periodSettings, 'id') as $id) {
                if (str_starts_with($id, 'divider') && !in_array($id, $rowIds, true)) {
                    $rows[] = [
                        'id' => $id,
                        'type' => [
                            'value' => '',
                            'class' => 'is-divider',
                        ],
                        'enabled' => true,
                    ];
                }
            }
        }

        // Keep a row for each saved period that's enabled but not registered, and for the dividers saved with them.
        // Otherwise saving the page for another reason would turn the period off.
        if ($includeUnavailable && !$this->enabledPeriods && !$this->_isSetInConfigFile('periodSettings')) {
            $rowIds = array_column($rows, 'id');
            $unavailableRows = [];
            $hasUnavailablePeriod = false;

            foreach ($periodSettings as $row) {
                $id = $row['id'] ?? null;

                if (!is_string($id) || empty($row['enabled']) || in_array($id, $rowIds, true)) {
                    continue;
                }

                $isDivider = str_starts_with($id, 'divider');
                $hasUnavailablePeriod = $hasUnavailablePeriod || !$isDivider;

                $unavailableRows[] = [
                    'id' => $id,
                    'type' => $isDivider ? [
                        'value' => '',
                        'class' => 'is-divider',
                    ] : Html::encode($this->_getUnavailableLabel($id)),
                    'enabled' => true,
                ];
            }

            // A divider has no name, so it would be an unexplained blank row without a period to go with it.
            if ($hasUnavailablePeriod) {
                array_push($rows, ...$unavailableRows);
            }
        }

        // Ensure that we re-order rows based on saved data.
        $savedOrder = array_column($periodSettings, 'id');

        usort($rows, function($a, $b) use ($savedOrder) {
            $indexA = array_search($a['id'], $savedOrder);
            $indexB = array_search($b['id'], $savedOrder);

            // If an item is not in $savedOrder, it should retain the default order
            $indexA = $indexA === false ? PHP_INT_MAX : $indexA;
            $indexB = $indexB === false ? PHP_INT_MAX : $indexB;

            return $indexA <=> $indexB;
        });

        return $rows;
    }

    public function getEnabledPeriods(): array
    {
        $nested = [];
        $currentGroup = [];

        // Convert flat structure to nested one
        foreach ($this->getPeriodSettingsRows() as $item) {
            if (!$item['enabled']) {
                continue;
            }

            if (str_starts_with($item['id'], 'divider')) {
                // If it's a divider, start a new group
                if (!empty($currentGroup)) {
                    $nested[] = $currentGroup;
                    $currentGroup = [];
                }
            } else {
                // Add enabled items to the current group
                $currentGroup[] = $item['id'];
            }
        }

        // Add the last group if it's not empty
        if (!empty($currentGroup)) {
            $nested[] = $currentGroup;
        }

        return $nested;
    }

    public function getDefaultGlobalPeriod(): string
    {
        return Last30Days::class;
    }

    /**
     * The default widget config with any missing keys filled in. Craft sets the stored and config file values after
     * `init()`, so `defaultWidgetConfig` itself can be empty or hold only some of the keys.
     */
    public function getResolvedDefaultWidgetConfig(): array
    {
        $defaults = [
            'type' => Line::class,
            'width' => 1,
        ];

        // A period without `inheritPeriod` is how 2.0 saved a default period, so new widgets keep using it.
        if (!isset($this->defaultWidgetConfig['period'])) {
            $defaults['inheritPeriod'] = true;
        }

        return $this->defaultWidgetConfig + $defaults;
    }

    public function getNewWidgetConfig(): array
    {
        $config = $this->getResolvedDefaultWidgetConfig();
        $enabledTypes = $this->getEnabledWidgetTypes();

        // The settings form always posts the hidden period select, so ignore a stored period while new widgets
        // inherit the dashboard range.
        if ($config['inheritPeriod'] ?? false) {
            unset($config['period']);
        }

        if ($enabledTypes && !in_array($config['type'] ?? null, $enabledTypes, true)) {
            $config['type'] = $enabledTypes[0];
        }

        $defaultWidget = Metrix::$plugin->getWidgets()->createWidget($config);

        $firstSource = Metrix::$plugin->getSources()->getAllConfiguredSources()[0] ?? null;

        if (!$defaultWidget->getSource() && $firstSource) {
            $defaultWidget->setSource($firstSource);
        }

        return $defaultWidget->getFrontEndData();
    }

    public function getCacheDuration(): int
    {
        if (!$this->enableCache) {
            return 1;
        }

        $duration = trim($this->cacheDuration);

        return ctype_digit($duration)
            ? (int)$duration
            : DateTimeHelper::intervalToSeconds(new DateInterval($duration));
    }

    public function getRealtimeInterval(): int
    {
        if (!$this->validate(['realtimeInterval'])) {
            throw new InvalidConfigException(Craft::t('metrix', 'Real-time refresh interval must be a whole number between 1 and 2147483 seconds.'));
        }

        return (int)$this->realtimeInterval * 1000;
    }


    // Protected Methods
    // =========================================================================

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['pluginName'], 'trim'];
        $rules[] = [['pluginName'], 'required'];
        $rules[] = [['realtimeInterval'], 'required'];
        // Browser timers use signed 32-bit millisecond delays.
        $rules[] = [['realtimeInterval'], 'integer', 'min' => 1, 'max' => 2147483];
        $rules[] = [['allowedPrivateProviderHosts'], 'each', 'rule' => ['string']];
        $rules[] = [['cacheDuration'], function($attribute) {
            try {
                $this->getCacheDuration();
            } catch (Exception $e) {
                $this->addError($attribute, Craft::t('metrix', 'Enter a valid date interval or a whole number of seconds.'));
            }
        }, 'skipOnEmpty' => false, 'when' => fn() => $this->enableCache];

        return $rules;
    }


    // Private Methods
    // =========================================================================

    private function _addUnavailableOptions(array $options, array $savedValues, string $setting): array
    {
        // The config file's values are left to the config file, so only keep what's stored.
        if ($this->_isSetInConfigFile($setting)) {
            return $options;
        }

        $availableValues = array_column($options, 'value');

        foreach ($savedValues as $value) {
            if (is_string($value) && $value !== '' && !in_array($value, $availableValues, true)) {
                $options[] = ['label' => $this->_getUnavailableLabel($value), 'value' => $value];
            }
        }

        return $options;
    }

    private function _getUnavailableLabel(string $class): string
    {
        return Craft::t('metrix', '{name} (unavailable)', ['name' => StringHelper::basename($class)]);
    }

    private function _isSetInConfigFile(string $setting): bool
    {
        return array_key_exists($setting, Craft::$app->getConfig()->getConfigFromFile('metrix'));
    }
}
