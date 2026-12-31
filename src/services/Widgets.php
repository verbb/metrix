<?php
namespace verbb\metrix\services;

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetInterface;
use verbb\metrix\events\WidgetEvent;
use verbb\metrix\helpers\DashboardWidget;
use verbb\metrix\records\Widget as WidgetRecord;
use verbb\metrix\widgets as widgetTypes;

use Craft;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\errors\MissingComponentException;
use craft\events\RegisterComponentTypesEvent;
use craft\helpers\ArrayHelper;
use craft\helpers\Component as ComponentHelper;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\Sequence;

use yii\base\Component;
use yii\base\InvalidConfigException;

use Exception;
use Throwable;

class Widgets extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_REGISTER_WIDGET_TYPES = 'registerWidgetTypes';
    public const EVENT_BEFORE_SAVE_WIDGET = 'beforeSaveWidget';
    public const EVENT_AFTER_SAVE_WIDGET = 'afterSaveWidget';
    public const EVENT_BEFORE_DELETE_WIDGET = 'beforeDeleteWidget';
    public const EVENT_AFTER_DELETE_WIDGET = 'afterDeleteWidget';

    // Widgets are deleted outright, so this records that one was ever added.
    public const WIDGETS_ADDED_SEQUENCE = 'metrix:widgetsAdded';


    // Properties
    // =========================================================================

    private ?MemoizableArray $_widgets = null;
    private bool $_widgetsAdded = false;


    // Public Methods
    // =========================================================================

    public function getAllWidgetTypes(): array
    {
        $widgetTypes = [
            widgetTypes\Bar::class,
            widgetTypes\Counter::class,
            widgetTypes\Line::class,
            widgetTypes\Pie::class,
            widgetTypes\Realtime::class,
            widgetTypes\Table::class,
        ];

        $event = new RegisterComponentTypesEvent([
            'types' => $widgetTypes,
        ]);

        $this->trigger(self::EVENT_REGISTER_WIDGET_TYPES, $event);

        return $event->types;
    }

    /**
     * Whether `$type` is a registered, settings-enabled widget class (not arbitrary).
     */
    public function isAllowedWidgetType(mixed $type): bool
    {
        if (!is_string($type) || $type === '') {
            return false;
        }

        return in_array($type, Metrix::$plugin->getSettings()->getEnabledWidgetTypes(), true);
    }

    public function createWidget(mixed $config): WidgetInterface
    {
        try {
            // If already a `MissingWidget` (typically serialized in preset), convert back
            if ($config['type'] === widgetTypes\MissingWidget::class) {
                $config['type'] = ArrayHelper::remove($config, 'expectedType');
                ArrayHelper::remove($config, 'errorMessage');
            }

            return ComponentHelper::createComponent($config, WidgetInterface::class);
        } catch (MissingComponentException|InvalidConfigException $e) {
            $config['errorMessage'] = $e->getMessage();
            $config['expectedType'] = $config['type'];
            unset($config['type']);

            return new widgetTypes\MissingWidget($config);
        }
    }

    public function clearCachedWidgets(): void
    {
        $this->_widgets = null;
    }

    public function getAllWidgets(): array
    {
        return $this->_widgets()->all();
    }

    public function getAllEnabledWidgets(): array
    {
        $widgets = [];

        $enabledTypes = Metrix::$plugin->getSettings()->getEnabledWidgetTypes();

        foreach ($this->_widgets()->all() as $widget) {
            if (in_array($widget::class, $enabledTypes)) {
                $widgets[] = $widget;
            }
        }

        return $widgets;
    }

    public function getWidgetById(int $id): ?WidgetInterface
    {
        return $this->_widgets()->firstWhere('id', $id);
    }

    public function getWidgetsForView(?string $viewHandle): array
    {
        $widgets = [];

        foreach ($this->getAllEnabledWidgets() as $widget) {
            if ($widget->getView()?->handle === $viewHandle) {
                $widgets[] = DashboardWidget::getData($widget);

                if ($widget::getAssetBundle()) {
                    Craft::$app->getView()->registerAssetBundle($widget::getAssetBundle());
                }
            }
        }

        return $widgets;
    }

    public function hasAddedWidgets(): bool
    {
        if ($this->getAllWidgets()) {
            return true;
        }

        return Sequence::current(self::WIDGETS_ADDED_SEQUENCE) > 0;
    }

    public function saveWidget(WidgetInterface $widget, bool $runValidation = true): bool
    {
        $isNewWidget = !$widget->id;

        // Fire a 'beforeSaveWidget' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_WIDGET)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_WIDGET, new WidgetEvent([
                'widget' => $widget,
                'isNew' => $isNewWidget,
            ]));
        }

        if ($runValidation && !$widget->validate()) {
            Craft::info('Widget not saved due to validation error.', __METHOD__);

            return false;
        }

        $widgetRecord = $this->_getWidgetRecordById($widget->id);
        $widgetRecord->sourceId = $widget->sourceId;
        $widgetRecord->viewId = $widget->viewId;
        $widgetRecord->type = $this->_storedType($widget);
        $widgetRecord->settings = $this->_storedSettings($widget);

        if ($isNewWidget) {
            $maxSortOrder = (new Query())
                ->from(['{{%metrix_widgets}}'])
                ->max('[[sortOrder]]');

            $widgetRecord->sortOrder = $maxSortOrder ? $maxSortOrder + 1 : 1;
        }

        $widgetRecord->save(false);

        if (!$widget->id) {
            $widget->id = $widgetRecord->id;
        }

        if ($isNewWidget) {
            $this->_recordWidgetAdded();
        }

        $this->_widgets = null;

        // Fire an 'afterSaveWidget' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_WIDGET)) {
            $this->trigger(self::EVENT_AFTER_SAVE_WIDGET, new WidgetEvent([
                'widget' => $widget,
                'isNew' => $isNewWidget,
            ]));
        }

        return true;
    }

    public function reorderWidgets(array $widgetIds): bool
    {
        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            foreach ($widgetIds as $widgetOrder => $widgetId) {
                $widgetRecord = $this->_getWidgetRecordById($widgetId);
                $widgetRecord->sortOrder = $widgetOrder + 1;
                $widgetRecord->save();
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        $this->_widgets = null;

        return true;
    }

    public function deleteWidgetById(int $widgetId): bool
    {
        $widget = $this->getWidgetById($widgetId);

        if (!$widget) {
            return false;
        }

        return $this->deleteWidget($widget);
    }

    public function deleteWidget(WidgetInterface $widget): bool
    {
        // Fire a 'beforeDeleteWidget' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_WIDGET)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_WIDGET, new WidgetEvent([
                'widget' => $widget,
            ]));
        }

        Db::delete('{{%metrix_widgets}}', ['id' => $widget->id]);
        $this->_widgets = null;

        // Fire an 'afterDeleteWidget' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_WIDGET)) {
            $this->trigger(self::EVENT_AFTER_DELETE_WIDGET, new WidgetEvent([
                'widget' => $widget,
            ]));
        }

        return true;
    }


    // Private Methods
    // =========================================================================

    private function _widgets(): MemoizableArray
    {
        if (!isset($this->_widgets)) {
            $widgets = [];

            foreach ($this->_createWidgetQuery()->all() as $result) {
                $widgets[] = $this->createWidget($result);
            }

            $this->_widgets = new MemoizableArray($widgets);
        }

        return $this->_widgets;
    }

    /**
     * A widget whose class is missing is stored under the class it expects, so it loads as that widget again once the
     * class is available.
     */
    private function _storedType(WidgetInterface $widget): string
    {
        if ($widget instanceof widgetTypes\MissingWidget && !empty($widget->expectedType)) {
            return $widget->expectedType;
        }

        return get_class($widget);
    }

    private function _storedSettings(WidgetInterface $widget): ?array
    {
        if (!$widget instanceof widgetTypes\MissingWidget) {
            return $widget->settings;
        }

        // On a missing widget, `$settings` only holds the settings its own class defines. Every widget's settings, such as
        // its width and title, are kept separately.
        $settings = $widget->getSettings();
        unset($settings['expectedType'], $settings['errorMessage'], $settings['settings']);

        return array_merge($widget->settings ?? [], $settings);
    }

    private function _createWidgetQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'sourceId',
                'viewId',
                'type',
                'settings',
                'sortOrder',
                'dateCreated',
                'dateUpdated',
                'uid',
            ])
            ->from(['{{%metrix_widgets}}'])
            ->orderBy(['sortOrder' => SORT_ASC]);
    }

    private function _getWidgetRecordById(?int $widgetId = null): ?WidgetRecord
    {
        if ($widgetId !== null) {
            $widgetRecord = WidgetRecord::findOne(['id' => $widgetId]);

            if (!$widgetRecord) {
                throw new Exception(Craft::t('metrix', 'No widget exists with the ID “{id}”.', ['id' => $widgetId]));
            }
        } else {
            $widgetRecord = new WidgetRecord();
        }

        return $widgetRecord;
    }

    private function _recordWidgetAdded(): void
    {
        if ($this->_widgetsAdded) {
            return;
        }

        if (Sequence::current(self::WIDGETS_ADDED_SEQUENCE) === 0) {
            Sequence::next(self::WIDGETS_ADDED_SEQUENCE);
        }

        $this->_widgetsAdded = true;
    }

}
