<?php
namespace verbb\metrix\helpers;

use verbb\metrix\Metrix;
use verbb\metrix\helpers\SemanticPresets;

use Craft;
use craft\base\MissingComponentInterface;
use craft\helpers\StringHelper;

class Options
{
    // Static Methods
    // =========================================================================

    public static function getSourceOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getSources()->getAllConfiguredSources() as $source) {
            $options[] = [
                'label' => $source->name,
                'value' => $source->handle,
                'capabilities' => $source->getCapabilities(),
            ];
        }

        return $options;
    }

    public static function getUnavailableSourceOptions(): array
    {
        $options = [];
        $configuredHandles = array_map(fn($source) => $source->handle, Metrix::$plugin->getSources()->getAllConfiguredSources());

        // A widget keeps its saved source when that source is turned off, loses its settings or loses its provider.
        // The widget's settings form offers the source as an extra option, so editing it doesn't swap in another one.
        foreach (Metrix::$plugin->getSources()->getAllSources() as $source) {
            if (in_array($source->handle, $configuredHandles, true)) {
                continue;
            }

            $label = $source->enabled === false
                ? Craft::t('metrix', '{name} (disabled)', ['name' => $source->name])
                : Craft::t('metrix', '{name} (unavailable)', ['name' => $source->name]);

            $option = [
                'label' => $label,
                'value' => $source->handle,
            ];

            // A missing provider's capabilities are unknown rather than absent. Leaving them out lets the form fall
            // back to allowing every chart type, so a Realtime widget on it isn't switched to another type.
            if (!$source instanceof MissingComponentInterface) {
                $option['capabilities'] = $source->getCapabilities();
            }

            $options[] = $option;
        }

        return $options;
    }

    /**
     * The widget types each view holds but the dashboard hides, keyed by view handle. A widget is hidden when its type
     * is turned off under Settings → Widgets or its class is no longer installed, and it comes back once the type is
     * available. A view that only has hidden widgets can then say so, instead of looking empty and offering presets,
     * which can only be applied to a view with no widgets at all.
     */
    public static function getHiddenWidgetTypes(array $viewHandles): array
    {
        $widgetsService = Metrix::$plugin->getWidgets();
        $hiddenTypes = [];

        foreach ($widgetsService->getAllWidgets() as $widget) {
            $viewHandle = $widget->getView()?->handle;

            if (!in_array($viewHandle, $viewHandles, true) || $widgetsService->isAllowedWidgetType($widget::class)) {
                continue;
            }

            $name = $widget instanceof MissingComponentInterface
                ? StringHelper::basename($widget->expectedType)
                : $widget::displayName();

            $hiddenTypes[$viewHandle][$name] = $name;
        }

        return array_map(fn(array $names) => array_values($names), $hiddenTypes);
    }

    public static function getPresetOptions(): array
    {
        $options = [];
        $definitions = SemanticPresets::getDefinitions();

        foreach (Metrix::$plugin->getPresets()->getAllEnabledPresets() as $preset) {
            $options[] = [
                'label' => $preset->name,
                'value' => $preset->handle,
                'description' => $definitions[$preset->handle]['description'] ?? '',
            ];
        }

        return $options;
    }

    public static function getWidgetTypeOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getWidgets()->getAllWidgetTypes() as $widgetType) {
            $options[] = ['label' => $widgetType::displayName(), 'value' => $widgetType];
        }

        return $options;
    }

    public static function getEnabledWidgetTypeOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getSettings()->getEnabledWidgetTypes() as $widgetType) {
            $options[] = ['label' => $widgetType::displayName(), 'value' => $widgetType];
        }

        return $options;
    }

    public static function getEnabledWidgetTypeSchemaOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getSettings()->getEnabledWidgetTypes() as $widgetType) {
            $options[] = [
                'type' => $widgetType,
                'schema' => array_values(array_filter($widgetType::getSettingsSchema())),
            ];
        }

        return $options;
    }

    public static function getWidthOptions(): array
    {
        return [
            ['label' => Craft::t('metrix', '1 Column'), 'value' => '1'],
            ['label' => Craft::t('metrix', '2 Columns'), 'value' => '2'],
            ['label' => Craft::t('metrix', '3 Columns'), 'value' => '3'],
        ];
    }

    public static function getPeriodOptions(): array
    {
        return array_merge(...static::getGroupedPeriodOptions());
    }

    public static function getEnabledPeriodOptions(): array
    {
        return array_merge(...static::getEnabledGroupedPeriodOptions());
    }

    public static function getGroupedPeriodOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getPeriods()->getGroupedPeriodTypes() as $groupKey => $group) {
            foreach ($group as $period) {
                $options[$groupKey][] = ['label' => $period::displayName(), 'value' => $period];
            }
        }

        return $options;
    }

    public static function getEnabledGroupedPeriodOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getSettings()->getEnabledPeriods() as $groupKey => $group) {
            foreach ($group as $period) {
                $options[$groupKey][] = ['label' => $period::displayName(), 'value' => $period];
            }
        }

        return $options;
    }

    public static function getViewOptions(): array
    {
        $options = [];

        foreach (Metrix::$plugin->getViews()->getAllViewableViews() as $view) {
            $scope = $view->getAnalyticsScope();

            $options[] = [
                'label' => $view->name,
                'value' => $view->handle,
                'analyticsScope' => $scope->isActive() ? [
                    'mode' => $scope->mode,
                    'summary' => $scope->getSummaryLabel(),
                ] : null,
            ];
        }

        return $options;
    }

    public static function resolveViewHandle(?string $requestedHandle, array $viewOptions): ?string
    {
        $handles = array_column($viewOptions, 'value');

        return in_array($requestedHandle, $handles, true)
            ? $requestedHandle
            : ($handles[0] ?? null);
    }

}
