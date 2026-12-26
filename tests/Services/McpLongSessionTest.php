<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Mcp\Exception\ToolCallException;
use Psr\Http\Message\RequestInterface;
use Tests\Support\AdminUser;
use verbb\metrix\Metrix;
use verbb\metrix\integrations\McpTools;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use yii\caching\TagDependency;

use craft\db\Query;
use craft\helpers\Db;
use craft\mcp\McpActor;

uses()->group('mcp');

/**
 * Umami with its answers in place of the network. It's saved under this class, so a source loaded again in the middle of
 * a session has an in-memory client too.
 */
final class LongSessionUmami extends Umami
{
    public static bool $refuseToken = false;
    public static int $signIns = 0;
    public static array $paths = [];

    public function getClient(): Client
    {
        return $this->_client ??= new Client([
            'base_uri' => $this->getBaseUrl(),
            'handler' => HandlerStack::create(function(RequestInterface $request) {
                $path = $request->getUri()->getPath();
                $json = fn(array $body, int $status = 200) => Create::promiseFor(new Response($status, ['Content-Type' => 'application/json'], json_encode($body)));

                if ($path === '/api/auth/login') {
                    return $json(['token' => 'fixture-' . ++self::$signIns]);
                }

                if (!str_ends_with($path, '/stats')) {
                    throw new LogicException('Unexpected request: ' . $path);
                }

                if (self::$refuseToken) {
                    self::$refuseToken = false;

                    return $json(['error' => ['code' => 'unauthorized']], 401);
                }

                self::$paths[] = $path;

                return $json(['pageviews' => 9, 'visitors' => 5, 'visits' => 6, 'bounces' => 1, 'totaltime' => 60]);
            }),
        ]);
    }
}

beforeEach(function() {
    if (!class_exists(\craft\services\Mcp::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    $plugin = Metrix::$plugin;
    $settings = $plugin->getSettings();
    $this->sessionServices = [$plugin->getSources(), $plugin->getViews(), $plugin->getWidgets()];
    $this->sessionSettings = [$settings->enableCache, $settings->enabledPeriods, $settings->enabledWidgetTypes];
    $settings->enableCache = false;
    $settings->enabledPeriods = [];
    $settings->enabledWidgetTypes = '*';
    $plugin->set('sources', new Sources());
    $plugin->set('views', new Views());
    $plugin->set('widgets', new Widgets());
    $this->sessionTransaction = Craft::$app->getDb()->beginTransaction();
    LongSessionUmami::$refuseToken = false;
    LongSessionUmami::$signIns = 0;
    LongSessionUmami::$paths = [];

    $this->handle = 'session' . bin2hex(random_bytes(6));
    $source = new LongSessionUmami([
        'enabled' => true,
        'name' => 'Before',
        'handle' => $this->handle,
        'baseUrl' => 'https://analytics.example.test/',
        'websiteId' => '6f1c1d3a-52b1-4a0c-9c55-0d6a4c4e4610',
        'username' => 'fixture',
        'password' => 'fixture',
    ]);
    expect($plugin->getSources()->saveSource($source))->toBeTrue();
    $view = new View(['name' => 'Before ' . $this->handle, 'handle' => $this->handle]);
    expect($plugin->getViews()->saveView($view))->toBeTrue();
    $widget = new Counter(['title' => 'Before', 'canonicalMetric' => 'visitors', 'inheritPeriod' => true]);
    $widget->setSource($source);
    $widget->setView($view);
    expect($plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    AdminUser::login();

    [$this->sourceId, $this->viewId, $this->widgetId] = [$source->id, $view->id, $widget->id];
    // The MCP SDK creates the class again for each call, as this does.
    $this->tools = fn(bool $isLongRunning = true): McpTools => new McpTools(new McpActor(), $isLongRunning);
    $this->listed = fn(array $list): ?array => collect($list)->firstWhere('handle', $this->handle);
    // What a new control panel request reads.
    $this->stored = fn() => (new Sources())->getSourceById($this->sourceId);
    // Another process changes the rows without this one's services hearing about it.
    $this->update = function(string $table, int $id, array $settings, array $columns = []): void {
        $stored = json_decode((string)(new Query())->select('settings')->from($table)->where(['id' => $id])->scalar(), true) ?: [];
        Db::update($table, $columns + ['settings' => json_encode($settings + $stored)], ['id' => $id]);
    };
    $this->change = function(): void {
        ($this->update)('{{%metrix_sources}}', $this->sourceId, [], ['name' => 'After']);
        ($this->update)('{{%metrix_views}}', $this->viewId, ['analyticsScope' => ['mode' => AnalyticsScope::MODE_PATH, 'pathPrefix' => '/fr']], ['name' => 'After ' . $this->handle]);
        ($this->update)('{{%metrix_widgets}}', $this->widgetId, ['title' => 'After', 'canonicalMetric' => 'pageviews']);
    };
});

afterEach(function() {
    if (!isset($this->sessionTransaction)) {
        return;
    }

    $plugin = Metrix::$plugin;
    $settings = $plugin->getSettings();
    $this->sessionTransaction->rollBack();
    TagDependency::invalidate(Craft::$app->getCache(), ['metrix']);
    [$settings->enableCache, $settings->enabledPeriods, $settings->enabledWidgetTypes] = $this->sessionSettings;
    [$sources, $views, $widgets] = $this->sessionServices;
    $plugin->set('sources', $sources);
    $plugin->set('views', $views);
    $plugin->set('widgets', $widgets);
});

it('lists sources, views and widgets as they’re stored at each call in a long session', function() {
    ($this->tools)()->listSources();
    $before = ($this->listed)(($this->tools)()->listViews()['views']);
    ($this->change)();

    $source = ($this->listed)(($this->tools)()->listSources()['sources']);
    $view = ($this->listed)(($this->tools)()->listViews()['views']);

    expect($before['scope'])->toBeNull()
        ->and($before['widgets'][0]['title'])->toBe('Before')
        ->and($source['name'])->toBe('After')
        ->and($view['name'])->toBe('After ' . $this->handle)
        ->and($view['scope'])->toBe('Path: /fr')
        ->and($view['widgets'][0]['title'])->toBe('After');
});

it('answers queries and widgets from the stored view and widget in a long session', function() {
    ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle);
    ($this->tools)()->widgetData($this->widgetId, 'last7Days');
    ($this->change)();

    $widget = ($this->tools)()->widgetData($this->widgetId, 'last7Days');

    expect(($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle)['scope'])->toBe('Path: /fr')
        ->and($widget['scope'])->toBe('Path: /fr')
        ->and($widget['widget']['title'])->toBe('After')
        ->and($widget['rows'][0][0])->toBe(9.0);
});

it('refuses every tool a source, view or widget that has been deleted during a long session', function() {
    ($this->tools)()->sourceSchema($this->handle);
    ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle);
    Db::delete('{{%metrix_widgets}}', ['id' => $this->widgetId]);
    Db::delete('{{%metrix_sources}}', ['id' => $this->sourceId]);

    expect(fn() => ($this->tools)()->sourceSchema($this->handle))->toThrow(ToolCallException::class, 'No enabled, configured source')
        ->and(fn() => ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle))->toThrow(ToolCallException::class, 'No enabled, configured source')
        ->and(fn() => ($this->tools)()->widgetData($this->widgetId))->toThrow(ToolCallException::class, 'you can access exists');
});

it('keeps a source connected when a long session signs in again', function() {
    ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle);

    // Someone clicks Connect in the control panel.
    expect(($this->stored)()->isConnected())->toBeFalse()
        ->and(($this->stored)()->checkConnection(false))->toBeTrue();

    LongSessionUmami::$refuseToken = true;
    ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle);

    expect(LongSessionUmami::$signIns)->toBe(2)
        ->and(($this->stored)()->isConnected())->toBeTrue();
});

it('keeps a source connected and uses its new settings when they change during a long session', function() {
    ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle);

    // Someone changes the Website ID, saves and clicks Connect.
    ($this->update)('{{%metrix_sources}}', $this->sourceId, ['websiteId' => '6f1c1d3a-52b1-4a0c-9c55-0d6a4c4e4611'], ['cache' => '[]']);
    expect(($this->stored)()->checkConnection(false))->toBeTrue();

    LongSessionUmami::$refuseToken = true;
    ($this->tools)()->query($this->handle, 'visitors', 'last7Days', view: $this->handle);

    expect(end(LongSessionUmami::$paths))->toContain('6f1c1d3a-52b1-4a0c-9c55-0d6a4c4e4611')
        ->and(($this->stored)()->isConnected())->toBeTrue();
});

it('leaves the loaded records alone outside Craft’s stdio server', function() {
    $source = Metrix::$plugin->getSources()->getSourceByHandle($this->handle);
    $source->name = 'Unsaved';

    // Craft's own container builds the tools for its HTTP server, inside one request for each call.
    $tools = Craft::$app->get('mcp')->getCapabilityContainer()->get(McpTools::class);

    expect(($this->listed)($tools->listSources()['sources'])['name'])->toBe('Unsaved')
        ->and(Metrix::$plugin->getSources()->getSourceByHandle($this->handle))->toBe($source)
        ->and(($this->listed)(($this->tools)()->listSources()['sources'])['name'])->toBe('Before');
});
