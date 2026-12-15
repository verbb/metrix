<?php

declare(strict_types=1);

use Mcp\Exception\ToolCallException;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\integrations\McpTools;
use verbb\metrix\models\View;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\Today;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use yii\caching\TagDependency;

uses()->group('mcp');

// Last 30 Days stays the default period when it's turned off for the dashboard, so the MCP tools must accept the
// default they advertise.
beforeEach(function() {
    if (!class_exists(\craft\services\Mcp::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    $plugin = Metrix::$plugin;
    $settings = $plugin->getSettings();
    $this->originalServices = [$plugin->getSources(), $plugin->getViews(), $plugin->getWidgets()];
    $this->originalSettings = [$settings->enableCache, $settings->enabledPeriods, $settings->enabledWidgetTypes];
    $settings->enableCache = false;
    $settings->enabledWidgetTypes = '*';
    $settings->enabledPeriods = [[Today::class, Yesterday::class], [Last7Days::class]];
    $plugin->set('sources', new Sources());
    $plugin->set('views', new Views());
    $plugin->set('widgets', new Widgets());
    $this->transaction = Craft::$app->getDb()->beginTransaction();

    $this->handle = 'mcpdefault' . bin2hex(random_bytes(6));
    expect($plugin->getSources()->saveSource(new Plausible([
        'enabled' => true,
        'name' => 'Default period',
        'handle' => $this->handle,
        'apiKey' => 'fixture',
        'siteId' => 'example.test',
    ])))->toBeTrue();
    $this->source = $plugin->getSources()->getSourceByHandle($this->handle);
    $this->view = new View(['name' => 'Default period ' . $this->handle, 'handle' => $this->handle]);
    expect($plugin->getViews()->saveView($this->view))->toBeTrue();

    $this->history = [];
    $this->total = fn(int $value): array => ['results' => [['metrics' => [$value], 'dimensions' => []]]];
    $this->tools = fn(): McpTools => Craft::$app->get('mcp')->getCapabilityContainer()->get(McpTools::class);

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
    [$settings->enableCache, $settings->enabledPeriods, $settings->enabledWidgetTypes] = $this->originalSettings;
    [$sources, $views, $widgets] = $this->originalServices;
    $plugin->set('sources', $sources);
    $plugin->set('views', $views);
    $plugin->set('widgets', $widgets);
});

it('accepts the advertised default period in queries when it’s turned off for the dashboard', function() {
    $list = ($this->tools)()->listSources();
    ProviderHttp::mock($this->source, [($this->total)(50), ($this->total)(40)], $this->history);

    $result = ($this->tools)()->query($this->handle, 'visitors', $list['defaultPeriod'], view: $this->view->handle);

    expect($list['defaultPeriod'])->toBe('last30Days')
        ->and(array_column($list['periods'], 'handle'))->toBe(['today', 'yesterday', 'last7Days'])
        ->and($result['period']['handle'])->toBe('last30Days')
        ->and($result['rows'])->toBe([[50, 25.0]]);
});

it('accepts the advertised default period for widgets that follow the dashboard', function() {
    $widget = new Counter(['canonicalMetric' => 'visitors', 'inheritPeriod' => true]);
    $widget->setSource($this->source);
    $widget->setView($this->view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    ProviderHttp::mock($this->source, [($this->total)(30), ($this->total)(20)], $this->history);

    $result = ($this->tools)()->widgetData($widget->id, 'last30Days');

    expect($result['period']['handle'])->toBe('last30Days')
        ->and($result['rows'])->toBe([[30, 50.0]]);
});

it('still rejects other periods that are turned off for the dashboard', function() {
    ($this->tools)()->query($this->handle, 'visitors', 'lastWeek', view: $this->view->handle);
})->throws(ToolCallException::class, 'isn’t an available period');
