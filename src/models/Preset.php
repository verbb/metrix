<?php
namespace verbb\metrix\models;

use verbb\metrix\Metrix;
use verbb\metrix\base\Widget;
use verbb\metrix\base\WidgetInterface;
use verbb\metrix\helpers\Options;
use verbb\metrix\records\Preset as PresetRecord;

use Craft;
use craft\base\SavableComponent;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;
use craft\helpers\UrlHelper;
use craft\validators\HandleValidator;
use craft\validators\UniqueValidator;

use DateTime;

class Preset extends SavableComponent
{
    // Properties
    // =========================================================================

    public ?string $name = null;
    public ?string $handle = null;
    public bool $enabled = true;
    public ?int $sortOrder = null;
    public array $widgets = [];
    public ?DateTime $dateCreated = null;
    public ?DateTime $dateUpdated = null;
    public ?string $uid = null;


    // Public Methods
    // =========================================================================

    public function __construct(array $config = [])
    {
        if (isset($config['widgets'])) {
            if (is_string($config['widgets']) && Json::isJsonObject($config['widgets'])) {
                $config['widgets'] = Json::decode($config['widgets']);
            }

            if (is_array($config['widgets'])) {
                $config['widgets'] = $this->normalizeWidgets($config['widgets']);
            }
        }

        parent::__construct($config);
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['name', 'handle'], 'trim'];
        $rules[] = [['name', 'handle'], 'required'];
        $rules[] = [['name'], 'string', 'max' => 255];
        $rules[] = [['handle'], 'string', 'max' => 64];
        $rules[] = [
            ['handle'],
            HandleValidator::class,
            'reservedWords' => ['id', 'dateCreated', 'dateUpdated', 'uid', 'title'],
        ];
        $rules[] = [
            ['name', 'handle'],
            UniqueValidator::class,
            'targetClass' => PresetRecord::class,
            'filter' => $this->id ? ['not', ['id' => $this->id]] : null,
        ];

        return $rules;
    }

    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('metrix', 'Name'),
            'handle' => Craft::t('app', 'Handle'),
        ];
    }

    public function getCpEditUrl(): string
    {
        return UrlHelper::cpUrl('metrix/settings/presets/edit/' . $this->id);
    }

    public function normalizeWidgets(array $widgetConfigs): array
    {
        $widgets = [];

        foreach ($widgetConfigs as $widgetConfig) {
            if ($widgetConfig instanceof WidgetInterface) {
                $widgets[] = $widgetConfig;

                continue;
            }

            // Strip off any invalid content from the front-end
            ArrayHelper::remove($widgetConfig, 'id');
            ArrayHelper::remove($widgetConfig, 'metricLabel');
            ArrayHelper::remove($widgetConfig, 'dimensionLabel');
            ArrayHelper::remove($widgetConfig, 'periodLabel');
            ArrayHelper::remove($widgetConfig, 'displayTitle');

            // Null source is okay here, as that might not be setup yet
            if (array_key_exists('source', $widgetConfig) && $widgetConfig['source'] === null) {
                ArrayHelper::remove($widgetConfig, 'source');
            }

            // Presets aren't associated with a view
            ArrayHelper::remove($widgetConfig, 'view');

            // The editor posts raw picker values (`__canonical__:visitors`, or '' after a source or type
            // change) alongside any stale canonical fields, so normalize them into native/canonical storage
            // the same way dashboard widgets are. Only a missing or null value leaves the stored fields alone.
            $metric = $widgetConfig['metric'] ?? null;
            $dimension = $widgetConfig['dimension'] ?? null;

            $widget = Metrix::$plugin->getWidgets()->createWidget($widgetConfig);

            if ($widget instanceof Widget) {
                $widget->normalizePropertyFields($metric, $dimension);
            }

            $widgets[] = $widget;
        }

        return $widgets;
    }

    public function setWidgets(array $widgetConfigs): void
    {
        $this->widgets = $this->normalizeWidgets($widgetConfigs);
    }

    public function getWidgets(): array
    {
        return $this->widgets;
    }

    public function getFrontEndWidgets(): array
    {
        $widgets = [];

        // Presets often have no source set, because they can be saved at the project config level before
        // any sources exist. But when converting to widgets, they must have a source.
        $firstSource = Metrix::$plugin->getSources()->getAllConfiguredSources()[0] ?? null;

        foreach ($this->getWidgets() as $widget) {
            // A source that exists on another environment but not this one stays on the widget, and the editor shows it
            // as unavailable. Swapping in the first source would move the widget to it as soon as the preset is saved.
            $missingSourceHandle = $this->_getMissingSourceHandle($widget);

            if ($missingSourceHandle) {
                $widgets[] = array_merge($this->_getFrontEndData($widget), ['source' => $missingSourceHandle]);

                continue;
            }

            // Set a default source, if not already set
            if ($firstSource && !$widget->getSource()) {
                $widget->setSource($firstSource);
            }

            // Presets are independent of dashboard views, including when none exist.
            if (!$widget->getSource()) {
                continue;
            }

            $widgets[] = $this->_getFrontEndData($widget);
        }

        return $widgets;
    }

    public function getSerializedWidgets(): array
    {
        $widgets = [];

        foreach ($this->getWidgets() as $widget) {
            $widgetConfig = $widget->getSerializedWidget();
            $widgetConfig['type'] = get_class($widget);

            // Strip off any invalid content from the front-end
            ArrayHelper::remove($widgetConfig, 'id');
            ArrayHelper::remove($widgetConfig, 'metricLabel');
            ArrayHelper::remove($widgetConfig, 'dimensionLabel');
            ArrayHelper::remove($widgetConfig, 'periodLabel');
            ArrayHelper::remove($widgetConfig, 'view');

            $widgets[] = $widgetConfig;
        }

        return $widgets;
    }

    public function getComponentSettings(): array
    {
        $widgets = $this->getFrontEndWidgets();
        $widgetTypeOptions = Options::getEnabledWidgetTypeSchemaOptions();
        $newWidget = Widget::getNewWidgetConfig();
        $firstSource = Metrix::$plugin->getSources()->getAllConfiguredSources()[0] ?? null;

        return [
            'widgets' => $widgets,
            'widgetSettings' => $widgetTypeOptions,
            'newWidget' => $newWidget,
            'hasSource' => (bool)$firstSource,
            'sources' => Options::getSourceOptions(),
            'unavailableSources' => [...Options::getUnavailableSourceOptions(), ...$this->_getMissingSourceOptions()],
        ];
    }


    // Private Methods
    // =========================================================================

    private function _getFrontEndData(WidgetInterface $widget): array
    {
        $data = $widget->getFrontEndData();

        // The editor posts back what it's given, so a period that isn't registered here, such as one from a module that's
        // turned off, has to stay on the widget. Otherwise saving the preset would erase it.
        if ($widget instanceof Widget && $widget->period && empty($data['period'])) {
            $data['period'] = $widget->period;
        }

        return $data;
    }

    private function _getMissingSourceHandle(WidgetInterface $widget): ?string
    {
        if (!$widget instanceof Widget || $widget->getSource()) {
            return null;
        }

        // A widget only keeps a handle it couldn't resolve, so this is a source that doesn't exist here.
        return $widget->getSerializedWidget()['source'] ?? null;
    }

    private function _getMissingSourceOptions(): array
    {
        $options = [];

        foreach ($this->getWidgets() as $widget) {
            $handle = $this->_getMissingSourceHandle($widget);

            if (!$handle || isset($options[$handle])) {
                continue;
            }

            // There's no source to read a name or capabilities from. Without capabilities, the form offers every chart
            // type and dimension, as it does for a source whose provider is missing.
            $options[$handle] = [
                'label' => Craft::t('metrix', '{name} (unavailable)', ['name' => $handle]),
                'value' => $handle,
            ];
        }

        return array_values($options);
    }
}
