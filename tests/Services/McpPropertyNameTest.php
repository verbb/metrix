<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use Mcp\Exception\ToolCallException;
use Tests\Support\AdminUser;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\integrations\McpTools;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\sources\Umami;

uses()->group('mcp');

class McpPropertyNameSource extends CredentialsSource
{
    public static string $providerHandle = 'mcpPropertyName';
    public static bool $listFails = false;

    public static function displayName(): string
    {
        return 'Property names';
    }

    public function getClient(): Client
    {
        throw new LogicException('Nothing should be requested.');
    }

    public function fetchAvailableMetrics(): array
    {
        return [['label' => 'Requests', 'value' => 'requests']];
    }

    public function fetchAvailableDimensions(): array
    {
        if (self::$listFails) {
            throw new Exception('The list is unavailable.');
        }

        return [['label' => 'Country', 'value' => 'country']];
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        return ["{$widgetData->metric} by {$widgetData->dimension}" => 20];
    }
}

beforeEach(function() {
    if (!class_exists(\craft\services\Mcp::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    $plugin = Metrix::$plugin;
    $settings = $plugin->getSettings();
    $this->originalServices = [$plugin->getSources(), $plugin->getViews(), $plugin->getWidgets()];
    $this->originalSettings = [$settings->enableCache, $settings->enabledWidgetTypes];
    $settings->enableCache = false;
    $settings->enabledWidgetTypes = '*';
    $plugin->set('sources', new Sources());
    $plugin->set('views', new Views());
    $plugin->set('widgets', new Widgets());
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->metadataCacheKeys = [];
    McpPropertyNameSource::$listFails = false;

    $view = new View(['name' => 'Property names', 'handle' => 'propertyNames' . bin2hex(random_bytes(6))]);
    expect($plugin->getViews()->saveView($view))->toBeTrue();
    AdminUser::login();

    // Every source gets a mocked client before it's used, and a request past the given responses throws.
    $this->history = [];
    $this->save = function(SourceInterface $source, ?array $responses = null): SourceInterface {
        $source->name = $source->handle = 'names' . bin2hex(random_bytes(6));
        $source->enabled = true;
        expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue();
        $source = Metrix::$plugin->getSources()->getSourceByHandle($source->handle);

        if ($source instanceof Pirsch) {
            $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];
        }

        if ($responses !== null) {
            ProviderHttp::mock($source, $responses, $this->history);
        }

        return $source;
    };
    $this->mixpanel = function(array $responses): SourceInterface {
        $projectId = 'names-' . bin2hex(random_bytes(6));
        $this->metadataCacheKeys[] = 'metrix.mixPanel.metadata.' . $projectId;

        return ($this->save)(new MixPanel(['username' => 'fixture', 'password' => 'fixture', 'projectId' => $projectId]), $responses);
    };
    $this->events = function(string $event): array {
        $day = date('Y-m-d', strtotime('monday last week'));

        return ['data' => ['series' => [$day], 'values' => [$event => [$day => 42]]]];
    };
    $this->query = fn(SourceInterface $source, string $metric, ?string $dimension = null, bool $series = false): array => Craft::$app->get('mcp')
        ->getCapabilityContainer()
        ->get(McpTools::class)
        ->query($source->handle, $metric, 'lastWeek', $dimension, $series, $view->handle);
});

afterEach(function() {
    if (!isset($this->transaction)) {
        return;
    }

    foreach ($this->metadataCacheKeys as $key) {
        Craft::$app->getCache()->delete($key);
    }

    $plugin = Metrix::$plugin;
    $this->transaction->rollBack();
    [$plugin->getSettings()->enableCache, $plugin->getSettings()->enabledWidgetTypes] = $this->originalSettings;
    [$sources, $views, $widgets] = $this->originalServices;
    $plugin->set('sources', $sources);
    $plugin->set('views', $views);
    $plugin->set('widgets', $widgets);
});

it('accepts a source’s own value that shares a common name the source doesn’t map', function() {
    $result = ($this->query)(($this->save)(new McpPropertyNameSource()), 'requests', 'country');

    expect($result['rows'])->toBe([['requests by country', 20]])
        ->and($result['dimension'])->toBe(['value' => 'country', 'label' => 'Country']);
});

// Metrix would answer all of these with zeros or another metric's or dimension's numbers.
it('refuses a value Metrix would answer wrongly, before asking the provider', function(string $provider, string $name, string $metric, ?string $dimension = null, bool $series = false) {
    $source = ($this->save)(match ($provider) {
        'goatcounter' => new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']),
        'pirsch' => new Pirsch(['clientId' => 'fixture', 'clientSecret' => 'fixture', 'domainId' => 'fixture']),
        'simpleAnalytics' => new SimpleAnalytics(['hostname' => 'example.test', 'apiKey' => 'fixture']),
        'umami' => new Umami(['baseUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture', 'websiteId' => 'fixture']),
    }, []);

    expect(fn() => ($this->query)($source, $metric, $dimension, $series))->toThrow(ToolCallException::class, "doesn’t support the “{$name}”")
        ->and($this->history)->toBe([]);
})->with([
    'GoatCounter metric' => ['goatcounter', 'bounces', 'bounces'],
    'GoatCounter common metric' => ['goatcounter', 'sessions', 'sessions'],
    'Pirsch metric' => ['pirsch', 'page_views', 'page_views'],
    'Pirsch metric over time' => ['pirsch', 'bounces', 'bounces', null, true],
    'Pirsch metric by page' => ['pirsch', 'bounces', 'bounces', 'page'],
    'Pirsch dimension' => ['pirsch', 'city', 'visitors', 'city'],
    'Simple Analytics metric' => ['simpleAnalytics', 'bounces', 'bounces'],
    'Simple Analytics metric over time' => ['simpleAnalytics', 'seconds_on_page', 'seconds_on_page', null, true],
    'Simple Analytics metric by page' => ['simpleAnalytics', 'seconds_on_page', 'seconds_on_page', 'page'],
    'Umami metric' => ['umami', 'page_views', 'page_views'],
    'Umami metric by page' => ['umami', 'views', 'views', 'page'],
]);

it('accepts a value the source doesn’t list when Metrix can read the answer', function(Closure $source, array $response, string $metric, ?string $dimension, array $rows) {
    expect(($this->query)(($this->save)($source(), [$response, $response]), $metric, $dimension)['rows'])->toEqual($rows);
})->with([
    'Plausible by UTM source' => [
        fn() => new Plausible(['apiKey' => 'fixture', 'siteId' => 'example.test']),
        ['results' => [['metrics' => [9], 'dimensions' => ['newsletter']]]], 'visitors', 'visit:utm_source', [['newsletter', 9]],
    ],
    'Umami by page title' => [
        fn() => new Umami(['baseUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture', 'websiteId' => 'fixture']),
        [['name' => 'Home', 'visitors' => 4]], 'visitors', 'title', [['Home', 4]],
    ],
    'Umami total time by country' => [
        fn() => new Umami(['baseUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture', 'websiteId' => 'fixture']),
        [['name' => 'AU', 'visitors' => 4, 'totaltime' => 90]], 'totaltime', 'country', [['AU', 90]],
    ],
    'Fathom by UTM campaign' => [
        fn() => new Fathom(['apiKey' => 'fixture', 'siteId' => 'FIXTURE']),
        [['utm_campaign' => 'spring', 'visits' => '6']], 'visitors', 'utm_campaign', [['spring', 6]],
    ],
    'Simple Analytics by UTM campaign' => [
        fn() => new SimpleAnalytics(['hostname' => 'example.test', 'apiKey' => 'fixture']),
        ['ok' => true, 'utm_campaigns' => [['value' => 'spring', 'pageviews' => 8, 'visitors' => 3]]], 'visitors', 'utm_campaigns', [['spring', 3]],
    ],
]);

it('accepts a total the source doesn’t list when the provider returns it', function(Closure $source, array $response, string $metric, int $expected) {
    expect((int)($this->query)(($this->save)($source(), [$response, $response]), $metric)['rows'][0][0])->toBe($expected);
})->with([
    'Pirsch' => [fn() => new Pirsch(['clientId' => 'fixture', 'clientSecret' => 'fixture', 'domainId' => 'fixture']), ['visitors' => 42, 'bounces' => 23], 'bounces', 23],
    'Simple Analytics' => [fn() => new SimpleAnalytics(['hostname' => 'example.test', 'apiKey' => 'fixture']), ['ok' => true, 'seconds_on_page' => 31], 'seconds_on_page', 31],
    'Umami' => [fn() => new Umami(['baseUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture', 'websiteId' => 'fixture']), ['visitors' => 42, 'totaltime' => 600], 'totaltime', 600],
]);

it('leaves a value a custom source doesn’t list to that source', function() {
    expect(($this->query)(($this->save)(new McpPropertyNameSource()), 'event:signup', 'plan')['rows'])->toBe([['event:signup by plan', 20]]);
});

it('doesn’t refuse a value when the source’s list can’t be fetched', function() {
    McpPropertyNameSource::$listFails = true;

    expect(($this->query)(($this->save)(new McpPropertyNameSource()), 'requests', 'country')['rows'])->toBe([['requests by country', 20]]);
});

it('accepts a value the provider has since renamed', function() {
    // Plausible's Page was offered as `visit:page` before 2.1.
    $source = ($this->save)(new Plausible(['apiKey' => 'fixture', 'siteId' => 'example.test']), [['results' => [['metrics' => [9], 'dimensions' => ['/about']]]]]);
    $result = ($this->query)($source, 'visitors', 'visit:page');

    expect($result['rows'])->toBe([['/about', 9]])
        ->and($result['dimension']['label'])->toBe('Page');
});

it('accepts Mixpanel events, listed or not', function() {
    $listed = ($this->mixpanel)([['sessions', 'Sign Up'], ($this->events)('sessions'), ($this->events)('sessions')]);
    expect((int)($this->query)($listed, 'sessions')['rows'][0][0])->toBe(42);

    // Mixpanel leaves older events out of its list.
    $older = ($this->mixpanel)([($this->events)('Spring Sale'), ($this->events)('Spring Sale'), ['Sign Up']]);
    expect((int)($this->query)($older, 'Spring Sale')['rows'][0][0])->toBe(42);
});

it('refuses a common name that isn’t a Mixpanel event, unless the list can’t be fetched', function() {
    $source = ($this->mixpanel)([['Sign Up']]);
    expect(fn() => ($this->query)($source, 'visitors'))->toThrow(ToolCallException::class, 'doesn’t support the “visitors” metric');

    $failing = ($this->mixpanel)([new Response(503, [], '{"error":"Unavailable"}'), ($this->events)('visitors'), ($this->events)('visitors')]);
    expect((int)($this->query)($failing, 'visitors')['rows'][0][0])->toBe(42);
});
