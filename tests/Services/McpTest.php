<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Mcp\Exception\ToolCallException;
use Tests\Support\NonAdminUser;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\integrations\McpTools;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\models\View;
use verbb\metrix\periods\LastWeek;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use yii\caching\TagDependency;

uses()->group('mcp');

beforeEach(function() {
    if (!class_exists(\craft\services\Mcp::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    $plugin = Metrix::$plugin;
    $settings = $plugin->getSettings();
    $this->originalServices = [$plugin->getSources(), $plugin->getViews(), $plugin->getWidgets()];
    $this->originalSettings = [$settings->enableCache, $settings->cacheDuration, $settings->enabledWidgetTypes];
    $settings->enableCache = true;
    $settings->cacheDuration = 'PT10M';
    $settings->enabledWidgetTypes = '*';
    $plugin->set('sources', new Sources());
    $plugin->set('views', new Views());
    $plugin->set('widgets', new Widgets());
    $this->transaction = Craft::$app->getDb()->beginTransaction();

    // A unique handle keeps each test's widget data out of the others' cache entries.
    $this->handle = 'mcp' . bin2hex(random_bytes(6));
    $this->apiKey = 'fixture-secret-' . bin2hex(random_bytes(6));
    expect($plugin->getSources()->saveSource(new Plausible([
        'enabled' => true,
        'name' => 'Marketing site',
        'handle' => $this->handle,
        'apiKey' => $this->apiKey,
        'siteId' => 'example.test',
    ])))->toBeTrue();
    $this->source = $plugin->getSources()->getSourceByHandle($this->handle);

    $this->views = [];

    foreach (['everything' => null, 'news' => ['mode' => AnalyticsScope::MODE_PATH, 'pathPrefix' => '/news']] as $name => $scope) {
        $view = new View(['name' => $name . $this->handle, 'handle' => $name . $this->handle]);
        $view->setAnalyticsScope($scope);
        expect($plugin->getViews()->saveView($view))->toBeTrue();
        $this->views[$name] = $view;
    }

    $this->history = [];
    $this->mock = fn(array $responses) => ProviderHttp::mock($this->source, $responses, $this->history);
    $this->payload = fn(int $index): array => json_decode((string)$this->history[$index]['request']->getBody(), true);
    $this->tools = fn(): McpTools => Craft::$app->get('mcp')->getCapabilityContainer()->get(McpTools::class);
    $this->total = fn(int|float $value): array => ['results' => [['metrics' => [$value], 'dimensions' => []]]];

    Tests\Support\AdminUser::login();
});

afterEach(function() {
    if (!isset($this->transaction)) {
        return;
    }

    $plugin = Metrix::$plugin;
    $settings = $plugin->getSettings();
    $this->transaction->rollBack();
    TagDependency::invalidate(Craft::$app->getCache(), ['metrix']);
    [$settings->enableCache, $settings->cacheDuration, $settings->enabledWidgetTypes] = $this->originalSettings;
    [$sources, $views, $widgets] = $this->originalServices;
    $plugin->set('sources', $sources);
    $plugin->set('views', $views);
    $plugin->set('widgets', $widgets);
});

function mcpDashboardUser(array $views, array $extra = []): void
{
    NonAdminUser::loginWithPermissions([
        'metrix-dashboard',
        ...array_map(fn(View $view) => 'metrix-dashboard:' . $view->uid, $views),
        ...$extra,
    ]);
}

function mcpSavedCounter(View $view, Plausible $source, array $config = []): Counter
{
    $widget = new Counter(['canonicalMetric' => 'visitors', 'inheritPeriod' => true, ...$config]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();

    return $widget;
}

it('registers the Metrix tools with Craft’s MCP server', function() {
    expect(Craft::$app->get('mcp')->getCapabilityRegistry()->types())->toContain(McpTools::class);
});

it('offers every tool to read-only connections and hides query tools from dashboard-only users', function() {
    $mcp = Craft::$app->get('mcp');
    $original = $mcp->tokenScopes;
    $discovery = new \craft\mcp\CapabilityDiscovery(Craft::$app->getConfig()->getGeneral(), $mcp->getCapabilityRegistry());
    $metrixTools = fn(): array => array_values(array_filter(
        array_keys($discovery->discover(CRAFT_BASE_PATH, [])->getTools()),
        fn(string $name) => str_starts_with($name, 'metrix_'),
    ));

    try {
        $mcp->tokenScopes = [\craft\services\Mcp::SCOPE_READ];

        expect($metrixTools())->toEqualCanonicalizing([
            'metrix_sources_list', 'metrix_sources_schema', 'metrix_views_list', 'metrix_widgets_data', 'metrix_query',
        ]);

        mcpDashboardUser([$this->views['everything']]);

        expect($metrixTools())->toEqualCanonicalizing(['metrix_sources_list', 'metrix_views_list', 'metrix_widgets_data']);

        NonAdminUser::login();

        expect($metrixTools())->toBe([])
            ->and($discovery->discoverPublic(CRAFT_BASE_PATH, [])->getTools())->not->toHaveKey('metrix_query');
    } finally {
        $mcp->tokenScopes = $original;
    }
});

it('lists sources, providers and periods without credentials', function() {
    $result = ($this->tools)()->listSources();
    $source = collect($result['sources'])->firstWhere('handle', $this->handle);

    expect($result['canQuery'])->toBeTrue()
        ->and($result['defaultPeriod'])->toBe('last30Days')
        ->and(array_column($result['periods'], 'handle'))->toContain('lastWeek', 'today', 'allTime')
        ->and(collect($result['periods'])->firstWhere('handle', 'lastWeek')['comparedWith'])->toBe('2 Weeks Ago')
        ->and($source['provider'])->toBe(['handle' => 'plausible', 'name' => 'Plausible'])
        ->and($source['commonMetrics'])->toContain('visitors', 'pageviews')
        ->and($source['commonMetrics'])->not->toContain('sessions')
        ->and($source['commonDimensions'])->toContain('page', 'country')
        ->and($source)->not->toHaveKey('settings')
        ->and(json_encode($result))->not->toContain($this->apiKey);
});

it('lets dashboard users list sources but not query them', function() {
    mcpDashboardUser([$this->views['everything']]);

    expect(($this->tools)()->listSources()['canQuery'])->toBeFalse();

    ($this->tools)()->query($this->handle, 'visitors');
})->throws(ToolCallException::class, 'manage views and dashboard layouts');

it('refuses every tool to users without dashboard access', function(string $method, array $arguments) {
    NonAdminUser::login();

    ($this->tools)()->$method(...$arguments);
})->with([
    'sources' => ['listSources', []],
    'views' => ['listViews', []],
    'widget data' => ['widgetData', [1]],
])->throws(ToolCallException::class, 'not authorized');

it('lists a source’s common and provider metrics and dimensions', function() {
    $schema = ($this->tools)()->sourceSchema($this->handle);

    expect($schema['metrics'])->toContain(['value' => 'visitors', 'label' => 'Unique visitors', 'common' => true])
        ->and($schema['metrics'])->toContain(['value' => 'visit_duration', 'label' => 'Visit Duration', 'common' => false])
        ->and(array_column($schema['dimensions'], 'value'))->toContain('country', 'visit:country');
});

it('answers how traffic did last week with a total compared with the week before', function() {
    ($this->mock)([($this->total)(120), ($this->total)(100)]);

    $result = ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $this->views['everything']->handle);
    $range = LastWeek::getDateRange();

    expect($result['rows'])->toBe([[120, 20.0]])
        ->and($result['columns'][1]['format'])->toBe('percentageChange')
        ->and($result['metric'])->toBe(['value' => 'visitors', 'label' => 'Unique visitors'])
        ->and($result['period']['handle'])->toBe('lastWeek')
        ->and($result['period']['start'])->toBe($range['start']->format(DATE_ATOM))
        ->and($result['period']['comparedWith']['name'])->toBe('2 Weeks Ago')
        ->and($result['scope'])->toBeNull()
        ->and($result['fromCache'])->toBeFalse()
        ->and(($this->payload)(0)['date_range'][0])->toBe($range['start']->format(DATE_ATOM))
        ->and(($this->payload)(1)['date_range'][0])->toBe(LastWeek::getPreviousDateRange()['start']->format(DATE_ATOM));
});

it('reuses Metrix’s widget data cache and limits refreshes', function() {
    ($this->mock)([($this->total)(120), ($this->total)(100), ($this->total)(130), ($this->total)(100)]);
    $view = $this->views['everything']->handle;

    ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $view);
    $cached = ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $view);

    expect($cached['fromCache'])->toBeTrue()
        ->and($cached['rows'])->toBe([[120, 20.0]])
        ->and($this->history)->toHaveCount(2);

    $fresh = ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $view, refresh: true);

    expect($fresh['rows'])->toBe([[130, 30.0]])
        ->and($this->history)->toHaveCount(4);

    ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $view, refresh: true);
})->throws(ToolCallException::class, 'refreshed recently');

it('returns a daily series with the previous period alongside', function() {
    $range = LastWeek::getDateRange();
    $previous = LastWeek::getPreviousDateRange();
    $day = fn($start, int $offset) => (clone $start)->modify("+{$offset} days")->format('Y-m-d');
    ($this->mock)([
        ['results' => [['metrics' => [5], 'dimensions' => [$day($range['start'], 0)]], ['metrics' => [7], 'dimensions' => [$day($range['start'], 1)]]]],
        ['results' => [['metrics' => [3], 'dimensions' => [$day($previous['start'], 0)]]]],
    ]);

    $result = ($this->tools)()->query($this->handle, 'pageviews', 'lastWeek', series: true, view: $this->views['everything']->handle);

    expect($result['rows'])->toHaveCount(7)
        ->and(array_slice($result['rows'], 0, 2))->toBe([[$day($range['start'], 0), 5], [$day($range['start'], 1), 7]])
        ->and($result['comparisonRows'][0])->toBe([$day($range['start'], 0), 3])
        ->and(($this->payload)(0)['dimensions'])->toBe(['time:day']);
});

it('breaks a metric down by dimension within the view’s analytics scope', function() {
    ($this->mock)([['results' => [
        ['metrics' => [4], 'dimensions' => ['Germany']],
        ['metrics' => [9], 'dimensions' => ['Australia']],
        ['metrics' => [6], 'dimensions' => ['Japan']],
    ]]]);

    $result = ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', dimension: 'country', view: $this->views['news']->handle, limit: 2);
    $payload = ($this->payload)(0);

    expect($result['rows'])->toBe([['Australia', 9], ['Japan', 6]])
        ->and($result['dimension'])->toBe(['value' => 'visit:country', 'label' => 'Country'])
        ->and($result['scope'])->toBe('Path: /news')
        ->and($result['comparisonRows'])->toBeNull()
        ->and($payload['dimensions'])->toBe(['visit:country'])
        ->and($payload['filters'][0])->toBe(['matches', 'event:page', ['^' . preg_quote('/news', '/')]]);
});

it('defaults queries to the first view the user can access', function() {
    ($this->mock)([($this->total)(8), ($this->total)(4)]);
    mcpDashboardUser([$this->views['news']], ['metrix-views']);

    $result = ($this->tools)()->query($this->handle, 'visitors', 'lastWeek');

    expect($result['view'])->toBe($this->views['news']->handle)
        ->and(($this->payload)(0)['filters'][0])->toBe(['matches', 'event:page', ['^' . preg_quote('/news', '/')]]);
});

it('rejects queries the source or site can’t answer', function(array $arguments, string $message) {
    $arguments['view'] ??= $this->views['everything']->handle;

    expect(fn() => ($this->tools)()->query($this->handle, ...$arguments))->toThrow(ToolCallException::class, $message);
})->with([
    'unsupported common metric' => [['metric' => 'sessions'], 'doesn’t support the “sessions” metric'],
    'unknown period' => [['metric' => 'visitors', 'period' => 'nextYear'], 'isn’t an available period'],
    'dimension and series' => [['metric' => 'visitors', 'dimension' => 'page', 'series' => true], 'not both'],
    'limit without a dimension' => [['metric' => 'visitors', 'limit' => 5], 'needs a dimension'],
    'inaccessible view' => [['metric' => 'visitors', 'view' => 'missing'], 'you can access'],
]);

it('rejects unknown sources and widget types the site has turned off', function() {
    expect(fn() => ($this->tools)()->query('missing', 'visitors'))->toThrow(ToolCallException::class, 'No enabled, configured source');

    Metrix::$plugin->getSettings()->enabledWidgetTypes = [Counter::class];

    ($this->tools)()->query($this->handle, 'visitors', series: true, view: $this->views['everything']->handle);
})->throws(ToolCallException::class, 'turned off for this site');

it('reports provider errors without credentials', function() {
    ($this->mock)([new Response(401, ['Content-Type' => 'application/json'], json_encode(['error' => 'Invalid API key or site ID.']))]);

    try {
        ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $this->views['everything']->handle);
        $this->fail('The provider error should become a tool error.');
    } catch (ToolCallException $e) {
        expect($e->getMessage())->toContain('Invalid API key or site ID.')
            ->and($e->getMessage())->not->toContain($this->apiKey);
    }
});

it('lists only the views and widgets the user can access', function() {
    $widget = mcpSavedCounter($this->views['news'], $this->source, ['title' => 'News visitors']);
    mcpSavedCounter($this->views['everything'], $this->source);
    mcpDashboardUser([$this->views['news']]);

    $views = ($this->tools)()->listViews()['views'];

    expect(array_column($views, 'handle'))->toBe([$this->views['news']->handle])
        ->and($views[0]['scope'])->toBe('Path: /news')
        ->and($views[0]['widgets'])->toBe([[
            'id' => $widget->id,
            'type' => 'Counter',
            'title' => 'News visitors',
            'source' => $this->handle,
            'metric' => 'Unique visitors',
            'dimension' => null,
            'period' => 'last30Days',
            'followsDashboardPeriod' => true,
        ]]);
});

it('reads a widget’s data for a dashboard period and refuses widgets in other views', function() {
    $news = mcpSavedCounter($this->views['news'], $this->source);
    $other = mcpSavedCounter($this->views['everything'], $this->source);
    ($this->mock)([($this->total)(30), ($this->total)(20)]);
    mcpDashboardUser([$this->views['news']]);

    $result = ($this->tools)()->widgetData($news->id, 'lastWeek');

    expect($result['rows'])->toBe([[30, 50.0]])
        ->and($result['period']['handle'])->toBe('lastWeek')
        ->and($result['scope'])->toBe('Path: /news')
        ->and(($this->payload)(0)['filters'][0])->toBe(['matches', 'event:page', ['^' . preg_quote('/news', '/')]]);

    ($this->tools)()->widgetData($other->id);
})->throws(ToolCallException::class, 'you can access');

it('keeps a widget’s own period when it doesn’t follow the dashboard', function() {
    $widget = mcpSavedCounter($this->views['everything'], $this->source, ['period' => LastWeek::class, 'inheritPeriod' => false]);
    ($this->mock)([($this->total)(5), ($this->total)(5)]);

    expect(($this->tools)()->widgetData($widget->id, 'today')['period']['handle'])->toBe('lastWeek');
});
