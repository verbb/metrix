<?php
namespace verbb\metrix\integrations;

use verbb\metrix\Metrix;
use verbb\metrix\base\Source;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\base\WidgetInterface;
use verbb\metrix\helpers\Canonical;
use verbb\metrix\models\View;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Table;
use verbb\metrix\widgets\data\RealtimeData;

use Craft;
use craft\console\Application as ConsoleApplication;
use craft\elements\User;
use craft\mcp\McpActor;
use craft\mcp\attributes\RequiresPermission;

use DateTime;
use Throwable;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;

/**
 * Read-only Metrix tools for Craft's MCP server (Craft 5.12+).
 *
 * Every tool follows the dashboard's permissions. Dashboard access lists sources and reads the widgets in views the
 * user can access, and ad hoc queries need the same "Manage views and dashboard layouts" permission the dashboard
 * requires to build a widget. Queries always run through a view, so its analytics scope applies just as it does
 * to that view's widgets. Data comes from Metrix's widget data pipeline, which keeps its cache and fetch locking.
 */
class McpTools
{
    // Constants
    // =========================================================================

    // Matches the dashboard's per-widget refresh cooldown, in seconds.
    private const REFRESH_COOLDOWN = 5;


    // Public Methods
    // =========================================================================

    public function __construct(
        private McpActor $_actor,
        private ?bool $_isLongRunning = null,
    ) {
        // Craft's stdio server is one console command for the whole session. Over HTTP, each call is its own request.
        $this->_isLongRunning ??= Craft::$app instanceof ConsoleApplication;
    }

    #[McpTool(
        name: 'metrix_sources_list',
        description: 'Lists the Metrix analytics sources, their providers and capabilities, and the date range periods queries accept. Never includes credentials or provider settings.',
        annotations: new ToolAnnotations(readOnlyHint: true),
    )]
    #[RequiresPermission('metrix-dashboard')]
    public function listSources(): array
    {
        $user = $this->_requireDashboardAccess();
        $sources = [];

        // The dashboard already lists every configured source for anyone who can open it.
        foreach (Metrix::$plugin->getSources()->getAllConfiguredSources() as $source) {
            $capabilities = $source->getCapabilities();

            $sources[] = [
                'id' => $source->id,
                'handle' => $source->handle,
                'name' => $source->name,
                'provider' => [
                    'handle' => $source->getProviderHandle(),
                    'name' => $source->getProviderName(),
                ],
                'connected' => $source->isConnected(),
                'supportsDimensions' => $capabilities['dimensions'],
                'supportsRealtime' => $capabilities['realtime'],
                'supportsAnalyticsScope' => $capabilities['analyticsScope'],
                'commonMetrics' => $this->_commonKeys($source, 'metrics'),
                'commonDimensions' => $capabilities['dimensions'] ? $this->_commonKeys($source, 'dimensions') : [],
            ];
        }

        return [
            'canQuery' => $this->_canManageViewLayouts($user),
            'defaultPeriod' => $this->_periodHandle(Metrix::$plugin->getSettings()->getDefaultGlobalPeriod()),
            'periods' => array_map(fn(string $period) => [
                'handle' => $this->_periodHandle($period),
                'name' => $period::displayName(),
                'comparedWith' => $period::previousDisplayName() ?: null,
            ], $this->_enabledPeriods()),
            'sources' => $sources,
        ];
    }

    #[McpTool(
        name: 'metrix_sources_schema',
        description: 'Lists the metrics and dimensions a Metrix source accepts in metrix_query. Common values work across providers, and the rest are the provider’s own.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: true),
    )]
    #[RequiresPermission('metrix-dashboard')]
    #[RequiresPermission('metrix-views')]
    public function sourceSchema(
        #[Schema(description: 'Source handle from metrix_sources_list.')]
        string $source,
    ): array {
        $this->_requireQueryAccess();
        $sourceModel = $this->_source($source);

        try {
            $metrics = $this->_propertyOptions($sourceModel->getAvailableMetrics());
            $dimensions = $sourceModel->supportsDimensions() ? $this->_propertyOptions($sourceModel->getAvailableDimensions()) : [];
        } catch (Throwable $e) {
            throw new ToolCallException($this->_errorMessage($sourceModel, $e));
        }

        return [
            'source' => $sourceModel->handle,
            'metrics' => $metrics,
            'dimensions' => $dimensions,
        ];
    }

    #[McpTool(
        name: 'metrix_views_list',
        description: 'Lists the Metrix dashboard views the user can access, with each view’s analytics scope and widgets.',
        annotations: new ToolAnnotations(readOnlyHint: true),
    )]
    #[RequiresPermission('metrix-dashboard')]
    public function listViews(): array
    {
        $user = $this->_requireDashboardAccess();
        $views = [];

        foreach ($this->_accessibleViews($user) as $view) {
            $widgets = [];

            foreach (Metrix::$plugin->getWidgets()->getAllEnabledWidgets() as $widget) {
                if ($widget->viewId === $view->id) {
                    $widgets[] = $this->_widgetSummary($widget);
                }
            }

            $views[] = [
                'handle' => $view->handle,
                'name' => $view->name,
                'scope' => $this->_scopeSummary($view),
                'widgets' => $widgets,
            ];
        }

        return ['views' => $views];
    }

    #[McpTool(
        name: 'metrix_widgets_data',
        description: 'Returns the data behind a Metrix dashboard widget, as the dashboard shows it. Widgets that follow the dashboard’s date range accept a period.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: true),
    )]
    #[RequiresPermission('metrix-dashboard')]
    public function widgetData(
        #[Schema(description: 'Widget ID from metrix_views_list.')]
        int $widgetId,
        #[Schema(description: 'Period handle from metrix_sources_list. Only applies to widgets that follow the dashboard’s date range.')]
        ?string $period = null,
        #[Schema(description: 'Fetch fresh data from the provider instead of the cache. Each widget can refresh once every few seconds.')]
        bool $refresh = false,
    ): array {
        $user = $this->_requireDashboardAccess();
        $widget = Metrix::$plugin->getWidgets()->getWidgetById($widgetId);
        $view = $widget?->getView();

        if (!$widget || !$view || !$this->_canAccessView($user, $view)) {
            throw new ToolCallException("No widget {$widgetId} you can access exists.");
        }

        $globalPeriod = $period !== null ? $this->_period($period) : null;

        // Share the dashboard's refresh budget for this widget.
        if ($refresh) {
            $this->_requireRefreshBudget('metrix:widget-refresh:' . $user->id . ':' . $widget->id);
        }

        $data = $this->_widgetData($widget, $globalPeriod, $refresh);

        return [
            'widget' => $this->_widgetSummary($widget),
            'view' => $view->handle,
            'scope' => $this->_scopeSummary($view),
            'period' => $this->_isRealtime($widget) ? null : $this->_periodSummary($widget->getResolvedPeriod($globalPeriod)),
            ...$data,
        ];
    }

    #[McpTool(
        name: 'metrix_query',
        description: 'Queries a metric from a Metrix source over a period. Returns a total compared with the previous period, a series of totals over the period compared with the previous period, or the top values of a dimension.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: true),
    )]
    #[RequiresPermission('metrix-dashboard')]
    #[RequiresPermission('metrix-views')]
    public function query(
        #[Schema(description: 'Source handle from metrix_sources_list.')]
        string $source,
        #[Schema(description: 'A common metric such as visitors or pageviews, or a provider metric from metrix_sources_schema.')]
        string $metric,
        #[Schema(description: 'Period handle from metrix_sources_list, such as lastWeek. Defaults to the dashboard’s default period.')]
        ?string $period = null,
        #[Schema(description: 'Break the metric down by a common dimension such as page or country, or a provider dimension. Dimension results have no comparison.')]
        ?string $dimension = null,
        #[Schema(description: 'Return the metric over time instead of a single total.')]
        bool $series = false,
        #[Schema(description: 'View handle from metrix_views_list, whose analytics scope filters the data. Defaults to the first view you can access.')]
        ?string $view = null,
        #[Schema(description: 'Number of dimension rows to return.', minimum: 1, maximum: 500)]
        ?int $limit = null,
        #[Schema(description: 'Fetch fresh data from the provider instead of the cache. The same query can refresh once every few seconds.')]
        bool $refresh = false,
    ): array {
        $user = $this->_requireQueryAccess();
        $sourceModel = $this->_source($source);
        $viewModel = $this->_view($user, $view);
        $periodClass = $period !== null ? $this->_period($period) : Metrix::$plugin->getSettings()->getDefaultGlobalPeriod();

        if ($dimension !== null && $series) {
            throw new ToolCallException('Use either a dimension or a series, not both.');
        }

        if ($dimension !== null && !$sourceModel->supportsDimensions()) {
            throw new ToolCallException("The “{$sourceModel->handle}” source doesn’t support dimensions.");
        }

        if ($limit !== null && ($dimension === null || $limit < 1 || $limit > 500)) {
            throw new ToolCallException('A limit needs a dimension and must be between 1 and 500.');
        }

        // Each answer has the same shape as the matching dashboard widget, so build an unsaved one. Its data shares
        // the cache of any saved widget with the same settings.
        $type = match (true) {
            $dimension !== null => Table::class,
            $series => Line::class,
            default => Counter::class,
        };

        if (!Metrix::$plugin->getWidgets()->isAllowedWidgetType($type)) {
            throw new ToolCallException('This query needs the ' . $type::displayName() . ' widget type, which is turned off for this site.');
        }

        /* @var WidgetInterface $widget */
        $widget = Metrix::$plugin->getWidgets()->createWidget([
            'type' => $type,
            'period' => $periodClass,
            'inheritPeriod' => false,
            'limit' => $limit,
        ]);
        $widget->setSource($sourceModel);
        $widget->setView($viewModel);
        $widget->normalizePropertyFields(
            $this->_propertyValue($sourceModel, $metric, 'metrics', $type),
            $dimension !== null ? $this->_propertyValue($sourceModel, $dimension, 'dimensions', $type) : null,
        );

        if ($refresh) {
            $queryKey = [$sourceModel->handle, $viewModel->handle, $type, $periodClass, $widget->getResolvedMetric(), $widget->getResolvedDimension(), $widget->getRowLimit()];
            $this->_requireRefreshBudget('metrix:query-refresh:' . $user->id . ':' . hash('sha256', serialize($queryKey)));
        }

        $data = $this->_widgetData($widget, null, $refresh);

        return [
            'source' => $sourceModel->handle,
            'view' => $viewModel->handle,
            'scope' => $this->_scopeSummary($viewModel),
            'metric' => [
                'value' => $widget->getResolvedMetric(),
                'label' => $widget->getMetricLabel(),
            ],
            'dimension' => $dimension !== null ? [
                'value' => $widget->getResolvedDimension(),
                'label' => $widget->getDimensionLabel(),
            ] : null,
            'period' => $this->_periodSummary($periodClass),
            ...$data,
        ];
    }


    // Private Methods
    // =========================================================================

    /**
     * Every tool calls this before it reads anything.
     */
    private function _requireDashboardAccess(): User
    {
        $this->_reloadRecords();

        $user = $this->_actor->user();

        if (!$user->can('metrix-dashboard')) {
            throw new ToolCallException('You are not authorized to view the Metrix dashboard.');
        }

        return $user;
    }

    /**
     * The services keep the records they load for as long as the process lasts. In a long session, later calls would miss
     * changes made elsewhere, and a source signing in again would write its old connection status back over a newer one.
     */
    private function _reloadRecords(): void
    {
        if (!$this->_isLongRunning) {
            return;
        }

        Metrix::$plugin->getSources()->clearCachedSources();
        Metrix::$plugin->getViews()->clearCachedViews();
        Metrix::$plugin->getWidgets()->clearCachedWidgets();
    }

    private function _requireQueryAccess(): User
    {
        $user = $this->_requireDashboardAccess();

        if (!$this->_canManageViewLayouts($user)) {
            throw new ToolCallException('Querying Metrix sources needs permission to manage views and dashboard layouts.');
        }

        return $user;
    }

    private function _canManageViewLayouts(User $user): bool
    {
        return $user->can('metrix-views');
    }

    private function _canAccessView(User $user, View $view): bool
    {
        return $user->can('metrix-dashboard:' . $view->uid);
    }

    /**
     * Checks view permissions against the MCP actor. Views::getAllViewableViews() skips them for console requests,
     * which includes Craft's stdio server.
     */
    private function _accessibleViews(User $user): array
    {
        return array_values(array_filter(
            Metrix::$plugin->getViews()->getAllViews(),
            fn(View $view) => $this->_canAccessView($user, $view),
        ));
    }

    private function _view(User $user, ?string $handle): View
    {
        if ($handle === null) {
            $view = $this->_accessibleViews($user)[0] ?? null;

            if (!$view) {
                throw new ToolCallException('You don’t have access to any Metrix views.');
            }

            return $view;
        }

        $view = Metrix::$plugin->getViews()->getViewByHandle($handle);

        if (!$view || !$this->_canAccessView($user, $view)) {
            throw new ToolCallException("No view “{$handle}” you can access exists.");
        }

        return $view;
    }

    private function _source(string $handle): SourceInterface
    {
        foreach (Metrix::$plugin->getSources()->getAllConfiguredSources() as $source) {
            if ($source->handle === $handle) {
                return $source;
            }
        }

        throw new ToolCallException("No enabled, configured source “{$handle}” exists.");
    }

    /**
     * Only the periods the dashboard offers, in its order.
     */
    private function _enabledPeriods(): array
    {
        $periods = array_merge(...Metrix::$plugin->getSettings()->getEnabledPeriods());

        return array_values(array_filter($periods, fn($period) => Metrix::$plugin->getPeriods()->isRegisteredPeriodType($period)));
    }

    /**
     * Accepts a period handle, such as `lastWeek`, or the period's class name. The default period is accepted even
     * when it's turned off for the dashboard, because queries and widgets still fall back to it and
     * `metrix_sources_list` reports it as `defaultPeriod`.
     */
    private function _period(string $value): string
    {
        $periods = $this->_enabledPeriods();
        $default = Metrix::$plugin->getSettings()->getDefaultGlobalPeriod();

        if (!in_array($default, $periods, true)) {
            $periods[] = $default;
        }

        foreach ($periods as $period) {
            if (strcasecmp($value, $period) === 0 || strcasecmp($value, $this->_periodHandle($period)) === 0) {
                return $period;
            }
        }

        throw new ToolCallException("“{$value}” isn’t an available period. Call metrix_sources_list for the periods you can use.");
    }

    private function _periodHandle(string $period): string
    {
        $position = strrpos($period, '\\');

        return lcfirst($position === false ? $period : substr($period, $position + 1));
    }

    private function _periodSummary(?string $period): ?array
    {
        if (!$period) {
            return null;
        }

        $previousName = $period::previousDisplayName();

        return [
            'handle' => $this->_periodHandle($period),
            'name' => $period::displayName(),
            ...$this->_dateRange($period::getDateRange()),
            'comparedWith' => $previousName ? [
                'name' => $previousName,
                ...$this->_dateRange($period::getPreviousDateRange()),
            ] : null,
        ];
    }

    private function _dateRange(array $range): array
    {
        $start = $range['start'] ?? null;
        $end = $range['end'] ?? null;

        return [
            'start' => $start instanceof DateTime ? $start->format(DATE_ATOM) : null,
            'end' => $end instanceof DateTime ? $end->format(DATE_ATOM) : null,
        ];
    }

    private function _scopeSummary(View $view): ?string
    {
        $scope = $view->getAnalyticsScope();

        return $scope->isActive() ? $scope->getSummaryLabel() : null;
    }

    private function _commonKeys(SourceInterface $source, string $property): array
    {
        $definitions = $property === 'metrics' ? Canonical::getMetrics() : Canonical::getDimensions();

        return array_values(array_filter(array_keys($definitions), fn(string $key) => ($property === 'metrics'
            ? $source->resolveCanonicalMetric($key)
            : $source->resolveCanonicalDimension($key)) !== null));
    }

    /**
     * Converts Metrix's picker options so common values use the plain key that metrix_query accepts.
     */
    private function _propertyOptions(array $options): array
    {
        return array_map(function(array $option) {
            $key = Canonical::canonicalKeyFromValue($option['value'] ?? null);

            return [
                'value' => $key ?? $option['value'] ?? null,
                'label' => $option['label'] ?? null,
                'common' => $key !== null,
            ];
        }, $options);
    }

    /**
     * Resolves a metric or dimension to the value a widget stores. Common keys win over provider values of the same
     * name, which map to the same thing for the providers that share them. A source that doesn't map a common key can
     * still list a value of its own by that name.
     */
    private function _propertyValue(SourceInterface $source, string $value, string $property, string $widgetType): string
    {
        $isMetric = $property === 'metrics';
        $definitions = $isMetric ? Canonical::getMetrics() : Canonical::getDimensions();
        $key = Canonical::canonicalKeyFromValue($value) ?? (isset($definitions[$value]) ? $value : null);

        if ($key === null) {
            if (!$this->_misreadsUnlistedValue($source, $value, $isMetric, $widgetType) || $this->_listsValue($source, $value, $isMetric)) {
                return $value;
            }
        } elseif (($isMetric ? $source->resolveCanonicalMetric($key) : $source->resolveCanonicalDimension($key)) !== null) {
            return Canonical::valueFromCanonicalKey($key);
        } elseif (!Canonical::isCanonicalValue($value) && $this->_listsValue($source, $value, $isMetric)) {
            return $value;
        }

        $label = $isMetric ? 'metric' : 'dimension';
        $name = $key ?? $value;

        throw new ToolCallException("The “{$source->handle}” source doesn’t support the “{$name}” {$label}. Call metrix_sources_schema for the values it accepts.");
    }

    private function _listsValue(SourceInterface $source, string $value, bool $isMetric): bool
    {
        try {
            $options = $isMetric ? $source->getAvailableMetrics() : $source->getAvailableDimensions();
        } catch (Throwable) {
            // The provider can still answer the query when its list can't be fetched, or say what's wrong itself.
            return true;
        }

        return in_array($value, array_map(fn(array $option) => (string)($option['value'] ?? ''), $options), true);
    }

    /**
     * Whether a source answers a value it doesn't list with zeros or another value's numbers. Every other source passes
     * the value to its provider, so it can still be used. Only covers Metrix's own classes, as one that extends them can
     * read more.
     */
    private function _misreadsUnlistedValue(SourceInterface $source, string $value, bool $isMetric, string $widgetType): bool
    {
        if (!$isMetric) {
            // Pirsch answers with pages.
            return $source::class === Pirsch::class;
        }

        $isTotal = $widgetType === Counter::class;

        // The metrics each source can still read from its provider's answer.
        $readable = match ($source::class) {
            GoatCounter::class => [],
            Pirsch::class => $isTotal ? ['bounces', 'cr', 'custom_metric_avg', 'custom_metric_total'] : [],
            SimpleAnalytics::class => $isTotal ? ['seconds_on_page'] : [],
            Umami::class => ['totaltime'],
            default => null,
        };

        return $readable !== null && !in_array($value, $readable, true);
    }

    private function _widgetSummary(WidgetInterface $widget): array
    {
        $data = $widget->getFrontEndData();
        $isRealtime = $this->_isRealtime($widget);

        return [
            'id' => $widget->id,
            'type' => $widget::displayName(),
            'title' => $data['displayTitle'],
            'source' => $data['source'],
            'metric' => $data['metricLabel'],
            'dimension' => $data['dimensionLabel'],
            'period' => !$isRealtime && $data['period'] ? $this->_periodHandle($data['period']) : null,
            'followsDashboardPeriod' => !$isRealtime && $data['inheritPeriod'],
        ];
    }

    private function _isRealtime(WidgetInterface $widget): bool
    {
        return $widget::getDataType() === RealtimeData::class;
    }

    private function _widgetData(WidgetInterface $widget, ?string $globalPeriod, bool $refresh): array
    {
        try {
            $data = $widget->getWidgetData($globalPeriod, $refresh);
        } catch (Throwable $e) {
            throw new ToolCallException($this->_errorMessage($widget->getSource(), $e));
        }

        $meta = $data['_meta'] ?? [];

        return [
            'columns' => array_map(fn(array $column) => array_filter([
                'id' => $column['id'] ?? null,
                'label' => $column['label'] ?? null,
                'type' => $column['type'] ?? null,
                'format' => $column['labelFormat'] ?? null,
            ], fn($value) => $value !== null && $value !== ''), $data['cols'] ?? []),
            'rows' => $data['rows'] ?? [],
            'comparisonRows' => $data['comparisonRows'] ?? null,
            'fetchedAt' => isset($meta['fetchedAt']) ? date(DATE_ATOM, (int)$meta['fetchedAt']) : null,
            'fromCache' => (bool)($meta['fromCache'] ?? false),
        ];
    }

    /**
     * Mirrors the dashboard's error handling, so a dead OAuth token disconnects the source and asks for a reconnect.
     */
    private function _errorMessage(?SourceInterface $source, Throwable $e): string
    {
        if ($source && Source::isOAuthReconnectFailure($e)) {
            Source::apiError($source, $e, false);
        }

        return Source::formatDashboardExceptionMessage($e);
    }

    private function _requireRefreshBudget(string $cacheKey): void
    {
        if (!Craft::$app->getCache()->add($cacheKey, true, self::REFRESH_COOLDOWN)) {
            throw new ToolCallException('This data was refreshed recently. Wait a few seconds before refreshing it again, or read it from the cache.');
        }
    }
}
