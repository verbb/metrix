<?php
namespace verbb\metrix\base;

use verbb\metrix\Metrix;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\helpers\Canonical;
use verbb\metrix\helpers\Options;
use verbb\metrix\models\View;
use verbb\metrix\sources\MissingSource;

use verbb\metrix\widgets\data\RealtimeData;

use Craft;
use craft\base\SavableComponent;

use Exception;
use Throwable;

abstract class Widget extends SavableComponent implements WidgetInterface
{
    // Static Methods
    // =========================================================================

    public static function supportsDimensions(): bool
    {
        return false;
    }

    public static function supportsCache(): bool
    {
        return true;
    }

    public static function getNewWidgetConfig(): array
    {
        return Metrix::$plugin->getSettings()->getNewWidgetConfig();
    }

    /** @deprecated Use {@see getNewWidgetConfig()}. */
    public static function getNewWigetConfig(): array
    {
        return static::getNewWidgetConfig();
    }

    public static function getAssetBundle(): ?string
    {
        return null;
    }


    // Properties
    // =========================================================================

    public ?int $sourceId = null;
    public ?int $viewId = null;
    public ?int $sortOrder = null;
    public ?string $uid = null;

    public ?string $period = null;
    public ?string $metric = null;
    public ?string $dimension = null;
    public ?string $canonicalMetric = null;
    public ?string $canonicalDimension = null;
    public ?bool $inheritPeriod = null;
    public ?int $width = null;
    public ?string $title = null;
    public ?string $subtitle = null;
    public ?int $limit = null;

    private ?SourceInterface $_source = null;
    private ?string $_sourceHandle = null;
    private ?View $_view = null;


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['period', 'metric', 'dimension', 'canonicalMetric', 'canonicalDimension', 'inheritPeriod', 'width', 'title', 'subtitle', 'limit'], 'safe'];
        $rules[] = [['limit'], 'number', 'integerOnly' => true, 'min' => 1, 'max' => 500];
        $rules[] = [
            ['period'],
            function(string $attribute): void {
                $period = $this->$attribute;

                if ($period !== null && $period !== '' && (!is_string($period) || !Metrix::$plugin->getPeriods()->isRegisteredPeriodType($period))) {
                    $this->addError($attribute, Craft::t('metrix', 'Select a valid date range.'));
                }
            },
        ];

        return $rules;
    }

    public function settingsAttributes(): array
    {
        $attributes = parent::settingsAttributes();
        $attributes[] = 'period';
        $attributes[] = 'metric';
        $attributes[] = 'dimension';
        $attributes[] = 'canonicalMetric';
        $attributes[] = 'canonicalDimension';
        $attributes[] = 'inheritPeriod';
        $attributes[] = 'width';
        $attributes[] = 'title';
        $attributes[] = 'subtitle';
        $attributes[] = 'limit';

        return $attributes;
    }

    public function getSource(): ?SourceInterface
    {
        if (!$this->_source && $this->sourceId) {
            $this->_source = Metrix::$plugin->getSources()->getSourceById($this->sourceId);
        }

        return $this->_source;
    }

    public function setSource(SourceInterface|string $source): void
    {
        $handle = null;

        if (is_string($source)) {
            $handle = $source;
            $source = Metrix::$plugin->getSources()->getSourceByHandle($source);
        }

        $this->_source = $source;
        // Preset handles can outlive a source or be deployed before it exists. Keep an unresolved
        // handle so project config rebuilds and preset re-saves don't drop it on this environment.
        $this->_sourceHandle = $source ? null : $handle;
        $this->sourceId = $source?->id;
    }

    public function getView(): ?View
    {
        if (!$this->_view && $this->viewId) {
            $this->_view = Metrix::$plugin->getViews()->getViewById($this->viewId);
        }

        return $this->_view;
    }

    public function setView(View $view): void
    {
        $this->_view = $view;
        $this->viewId = $view->id;
    }

    /**
     * Normalizes picker values into native and/or canonical storage fields.
     */
    public function normalizePropertyFields(?string $metric, ?string $dimension): void
    {
        if ($metric !== null) {
            if ($canonicalKey = Canonical::canonicalKeyFromValue($metric)) {
                $this->canonicalMetric = $canonicalKey;
                $this->metric = null;
            } else {
                $this->metric = $metric;
                $this->canonicalMetric = null;
            }
        }

        if ($dimension !== null) {
            if ($canonicalKey = Canonical::canonicalKeyFromValue($dimension)) {
                $this->canonicalDimension = $canonicalKey;
                $this->dimension = null;
            } else {
                $this->dimension = $dimension;
                $this->canonicalDimension = null;
            }
        }
    }

    public function getResolvedMetric(): ?string
    {
        // Picker may still pass `__canonical__:visitors` as the metric value before normalize.
        if ($this->metric) {
            if ($canonicalKey = Canonical::canonicalKeyFromValue($this->metric)) {
                return $this->getSource()?->resolveCanonicalMetric($canonicalKey);
            }

            return $this->metric;
        }

        if ($this->canonicalMetric && ($source = $this->getSource())) {
            return $source->resolveCanonicalMetric($this->canonicalMetric);
        }

        return null;
    }

    public function getResolvedDimension(): ?string
    {
        if ($this->dimension) {
            if ($canonicalKey = Canonical::canonicalKeyFromValue($this->dimension)) {
                return $this->getSource()?->resolveCanonicalDimension($canonicalKey);
            }

            return $this->dimension;
        }

        if ($this->canonicalDimension && ($source = $this->getSource())) {
            return $source->resolveCanonicalDimension($this->canonicalDimension);
        }

        return null;
    }

    public function getInheritPeriod(): bool
    {
        if ($this->inheritPeriod !== null) {
            return $this->inheritPeriod;
        }

        // Legacy widgets with an explicit period keep their own range until opted in.
        return $this->period === null;
    }

    public function getResolvedPeriod(?string $globalPeriod = null): ?string
    {
        // Dashboard header period applies only while this widget inherits the view range.
        if ($globalPeriod && $this->getInheritPeriod()) {
            $period = $globalPeriod;
        } else {
            $period = $this->period ?? ($this->getInheritPeriod() ? Metrix::$plugin->getSettings()->getDefaultGlobalPeriod() : null);
        }

        return Metrix::$plugin->getPeriods()->isRegisteredPeriodType($period) ? $period : null;
    }

    public function getPeriodLabel(?string $globalPeriod = null): ?string
    {
        $period = $this->getResolvedPeriod($globalPeriod);

        if ($period) {
            return $this->_getValueForLabel(Options::getPeriodOptions(), $period);
        }

        return null;
    }

    public function getMetricLabel(): ?string
    {
        if ($this->canonicalMetric) {
            return Canonical::getMetricLabel($this->canonicalMetric);
        }

        if ($source = $this->getSource()) {
            if (!$this->_canLookUpLabels($source)) {
                return $this->metric ?: null;
            }

            if ($this->metric) {
                try {
                    // Saved widgets can hold a value the provider has since renamed, which its requests still accept.
                    return $this->_getValueForLabel($source->fetchAvailableMetrics(), $source->resolveLegacyMetric($this->metric))
                        ?? $source->getUnlistedMetricLabel($this->metric);
                } catch (Throwable $e) {
                    // Label lookup must not take down the dashboard when OAuth/API is dead.
                    if (Source::isOAuthReconnectFailure($e)) {
                        Source::apiError($source, $e, false);
                    }

                    return $this->metric;
                }
            }
        }

        return null;
    }

    public function getDimensionLabel(): ?string
    {
        if ($canonicalDimension = $this->_getUsableCanonicalDimension()) {
            return Canonical::getDimensionLabel($canonicalDimension);
        }

        if ($source = $this->getSource()) {
            if (!$this->_canLookUpLabels($source)) {
                return $this->dimension ?: null;
            }

            if ($this->dimension) {
                try {
                    // Saved widgets can hold a value the provider has since renamed, which its requests still accept.
                    return $this->_getValueForLabel($source->fetchAvailableDimensions(), $source->resolveLegacyDimension($this->dimension));
                } catch (Throwable $e) {
                    if (Source::isOAuthReconnectFailure($e)) {
                        Source::apiError($source, $e, false);
                    }

                    return $this->dimension;
                }
            }
        }

        return null;
    }

    public function getRowLimit(): int
    {
        $limit = (int)($this->limit ?? 0);

        // Dimension widgets default to 10; plot/counter ignore this unless a source asks.
        if ($limit < 1) {
            return 10;
        }

        return min($limit, 500);
    }

    public function getDisplayTitle(): string
    {
        if ($this->title) {
            return $this->title;
        }

        $dimensionLabel = $this->getDimensionLabel();
        $metricLabel = $this->getMetricLabel();

        if ($dimensionLabel && $metricLabel) {
            return $dimensionLabel . ' - ' . $metricLabel;
        }

        return $metricLabel ?: Craft::t('metrix', 'Widget');
    }

    public function getFrontEndData(): array
    {
        $metricValue = $this->metric;

        if ($this->canonicalMetric) {
            $metricValue = Canonical::valueFromCanonicalKey($this->canonicalMetric);
        }

        $dimensionValue = $this->dimension;
        $canonicalDimension = $this->_getUsableCanonicalDimension();

        if ($canonicalDimension) {
            $dimensionValue = Canonical::valueFromCanonicalKey($canonicalDimension);
        }

        return [
            'id' => $this->id,
            'source' => $this->getSource()?->handle,
            'view' => $this->getView()?->handle,
            'type' => get_class($this),
            'period' => $this->getResolvedPeriod(),
            'inheritPeriod' => $this->getInheritPeriod(),
            'periodLabel' => $this->getPeriodLabel(),
            'metric' => $metricValue,
            'metricLabel' => $this->getMetricLabel(),
            'dimension' => $dimensionValue,
            'dimensionLabel' => $this->getDimensionLabel(),
            'canonicalMetric' => $this->canonicalMetric,
            'canonicalDimension' => $canonicalDimension,
            'width' => (string)$this->width,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'displayTitle' => $this->getDisplayTitle(),
            'limit' => $this->getRowLimit(),
        ];
    }

    public function getSerializedWidget(): array
    {
        $settings = $this->getSettings();

        // Presets store source by handle in project config (not sourceId).
        if ($source = $this->getSource()) {
            $settings['source'] = $source->handle;
        } elseif ($this->_sourceHandle) {
            $settings['source'] = $this->_sourceHandle;
        }

        return $settings;
    }

    public function getWidgetData(?string $globalPeriod = null, bool $refreshCache = false): array
    {
        $dataTypeClass = $this->getDataType();
        $source = $this->getSource();
        $period = $this->getResolvedPeriod($globalPeriod);

        if (!$source) {
            return [];
        }

        // A source whose provider class is no longer installed loads as a MissingSource, which can't
        // fetch anything. Say so plainly rather than failing on an undefined method.
        if ($source instanceof MissingSource) {
            throw new Exception(Craft::t('metrix', 'The “{source}” source can’t load data because its provider isn’t available. Check that the plugin or module that provides it is installed.', [
                'source' => $source->name,
            ]));
        }

        // Turning a source off stops Metrix using it everywhere else, so its widgets mustn't keep calling the
        // provider either. Re-enabling the source restores them unchanged. Only an explicit `false` counts, as
        // sources built in code can leave `enabled` unset.
        if ($source->enabled === false) {
            throw new Exception(Craft::t('metrix', 'The “{source}” source is disabled. Enable it in Sources to load this widget’s data.', [
                'source' => $source->name,
            ]));
        }

        if (!$period && $dataTypeClass !== RealtimeData::class) {
            return [];
        }

        $dimension = $this->getResolvedDimension();
        $canonicalDimension = $this->dimension ? Canonical::canonicalKeyFromValue($this->dimension) : $this->canonicalDimension;

        // A Common dimension the source can't map would otherwise run the source's query without a
        // breakdown, and show a total or a list of dates under the dimension's label.
        if (static::supportsDimensions() && $dimension === null && $canonicalDimension) {
            throw new Exception(Craft::t('metrix', '{dimension} isn’t available for the “{source}” source. Edit the widget to choose another dimension.', [
                'dimension' => Canonical::getDimensionLabel($canonicalDimension) ?? $canonicalDimension,
                'source' => $source->name,
            ]));
        }

        $metric = $this->getResolvedMetric();
        $canonicalMetric = $this->metric ? Canonical::canonicalKeyFromValue($this->metric) : $this->canonicalMetric;

        // The same goes for a Common metric, which some sources would answer with another metric's number. Widgets
        // without a metric field can still hold one from the type they were before, which doesn't matter there.
        if ($metric === null && $canonicalMetric && in_array('metric', array_column(static::getSettingsSchema(), 'name'), true)) {
            throw new Exception(Craft::t('metrix', '{metric} isn’t available for the “{source}” source. Edit the widget to choose another metric.', [
                'metric' => Canonical::getMetricLabel($canonicalMetric) ?? $canonicalMetric,
                'source' => $source->name,
            ]));
        }

        $dataType = new $dataTypeClass([
            'widget' => $this,
            'source' => $source,
            'period' => $period,
            'metric' => $metric,
            'dimension' => $dimension,
            'limit' => $this->getRowLimit(),
            // View-owned analytics scope (path/hostname/Craft site) — resolved server-side.
            'scope' => $this->getView()?->getAnalyticsScope(),
        ]);

        return $dataType->getData($refreshCache);
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        return $this->getSource()->fetchData($widgetData);
    }


    // Private Methods
    // =========================================================================

    /**
     * Before 2.4.0, changing a preset's Table or Pie to a type without dimensions kept its Common dimension, which then
     * showed in the widget's title. Leaving it out of the widget's data also clears it the next time the widget is saved.
     */
    private function _getUsableCanonicalDimension(): ?string
    {
        if (!$this->canonicalDimension || static::supportsDimensions()) {
            return $this->canonicalDimension;
        }

        try {
            // A custom widget can have a Dimension field without overriding `supportsDimensions()`.
            $fields = array_column(static::getSettingsSchema(), 'name');
        } catch (Throwable) {
            // The fields can't be read here, so keep what's stored.
            return $this->canonicalDimension;
        }

        return in_array('dimension', $fields, true) ? $this->canonicalDimension : null;
    }

    private function _getValueForLabel(array $options, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        foreach ($options as $option) {
            if ($option['value'] === $value) {
                return $option['label'];
            }
        }

        return null;
    }

    /**
     * Labels are looked up while the dashboard is built, so a source that's turned off is only used for them when that
     * doesn't call its provider.
     */
    private function _canLookUpLabels(SourceInterface $source): bool
    {
        return !$source instanceof Source || $source->enabled !== false || $source->hasLocalPropertyList();
    }
}
