<?php

declare(strict_types=1);

use craft\helpers\Json;
use craft\web\Response as WebResponse;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\helpers\DashboardWidget;
use verbb\metrix\models\Preset;
use verbb\metrix\models\View;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Realtime;

// An open dashboard only has the settings a widget had when the page loaded. It sends their key with each data request, and
// the widget-data action adds the current settings to the answer when the key is out of date.

beforeEach(function() {
    $this->editedTransaction = Craft::$app->getDb()->beginTransaction();
    $this->editedTypes = Metrix::$plugin->getSettings()->enabledWidgetTypes;
    $this->editedServices = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->editedServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    $suffix = bin2hex(random_bytes(5));
    $source = new Umami(['name' => 'Edited source ' . $suffix, 'handle' => 'edited' . $suffix, 'apiKey' => 'fixture', 'websiteId' => 'edited-site']);
    $view = new View(['name' => 'Edited view ' . $suffix, 'handle' => 'editedView' . $suffix]);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    $widget = new Realtime(['width' => 1]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    $this->editedWidgetId = $widget->id;

    // Widgets resolve their source through the service, so the provider's answers are mocked on that instance.
    $history = [];
    ProviderHttp::mock(Metrix::$plugin->getSources()->getSourceById($source->id), array_fill(0, 5, ['visitors' => 4]), $history);

    AdminUser::login();

    $this->dashboardData = fn(): array => DashboardWidget::getData(Metrix::$plugin->getWidgets()->getWidgetById($this->editedWidgetId));

    $this->edit = function(array $attributes): void {
        $widget = Metrix::$plugin->getWidgets()->getWidgetById($this->editedWidgetId);
        $widget->setAttributes($attributes);
        expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
        // Read it back from the database, as the next request would.
        Metrix::$plugin->getWidgets()->clearCachedWidgets();
    };

    $this->ask = function(string $action, array $params, string $method = 'GET'): WebResponse {
        CpRequestContext::activate('actions/metrix/dashboard/' . $action, $method);
        // The app keeps one response across tests, so start from a clean one to read this action's status.
        Craft::$app->set('response', Craft::createObject(WebResponse::class));
        $request = Craft::$app->getRequest();
        $request->getHeaders()->set('Accept', 'application/json');
        $method === 'GET' ? $request->setQueryParams($params) : $request->setBodyParams($params);

        $controller = new DashboardController('dashboard', Metrix::$plugin);
        $controller->enableCsrfValidation = false;

        return $controller->runAction($action);
    };
});

afterEach(function() {
    $this->editedTransaction->rollBack();
    Metrix::$plugin->getSettings()->enabledWidgetTypes = $this->editedTypes;

    foreach ($this->editedServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('leaves the answer as it was when the settings are current or no key is sent', function() {
    $current = ($this->ask)('widget-data', ['id' => $this->editedWidgetId, 'settingsKey' => ($this->dashboardData)()['settingsKey']]);
    ($this->edit)(['title' => 'Edited elsewhere']);
    $withoutKey = ($this->ask)('widget-data', ['id' => $this->editedWidgetId]);

    expect(array_keys($current->data))->toBe(['cols', 'rows', '_meta'])
        ->and(array_keys($withoutKey->data))->toBe(['cols', 'rows', '_meta']);
});

it('adds the current settings beside the figures when the widget was edited since the page loaded', function() {
    $loaded = ($this->dashboardData)();
    ($this->edit)(['title' => 'Edited elsewhere']);

    $data = ($this->ask)('widget-data', ['id' => $this->editedWidgetId, 'settingsKey' => $loaded['settingsKey']])->data;

    expect(array_keys($data))->toBe(['cols', 'rows', '_meta', '_widget'])
        ->and($data['_widget'])->toBe(($this->dashboardData)())
        ->and($data['_widget']['displayTitle'])->toBe('Edited elsewhere')
        ->and($data['_widget']['settingsKey'])->not->toBe($loaded['settingsKey']);
});

it('keeps the batch answer as it was', function() {
    ($this->edit)(['title' => 'Edited elsewhere']);
    $data = ($this->ask)('batch-widget-data', ['ids' => [$this->editedWidgetId]], 'POST')->data;

    expect(array_keys($data[$this->editedWidgetId]['data']))->toBe(['cols', 'rows', '_meta']);
});

it('does not send the settings of a widget the page would not have been given', function() {
    $loaded = ($this->dashboardData)();
    ($this->edit)(['title' => 'Edited elsewhere']);
    $settings = Metrix::$plugin->getSettings();
    $settings->enabledWidgetTypes = array_values(array_diff($settings->getEnabledWidgetTypes(), [Realtime::class]));

    $response = ($this->ask)('widget-data', ['id' => $this->editedWidgetId, 'settingsKey' => $loaded['settingsKey']]);

    expect($response->statusCode)->toBe(400)
        ->and($response->data)->not->toHaveKey('_widget')
        ->and($response->data)->not->toHaveKey('rows');
});

it('gives the page, a save and a duplicate the same key as a later request', function() {
    $key = ($this->dashboardData)()['settingsKey'];
    $view = Metrix::$plugin->getWidgets()->getWidgetById($this->editedWidgetId)->getView()->handle;
    $listed = ($this->ask)('widgets', ['view' => $view], 'POST')->data;
    $saved = ($this->ask)('save-widget', ['id' => $this->editedWidgetId, 'widget' => ['width' => 2]], 'POST')->data;
    $duplicate = ($this->ask)('duplicate-widget', ['id' => $this->editedWidgetId], 'POST')->data;

    expect(array_column($listed, 'settingsKey'))->toBe([$key])
        ->and($saved['settingsKey'])->toBe($key)
        ->and($duplicate['id'])->not->toBe($this->editedWidgetId)
        ->and($duplicate['settingsKey'])->toBe($key);
});

it('changes the key with the settings behind the figures, but not with the width', function() {
    $config = ['canonicalMetric' => 'pageviews', 'inheritPeriod' => false, 'period' => Last7Days::class, 'width' => 1];
    $key = DashboardWidget::getSettingsKey(new Counter($config));

    expect(DashboardWidget::getSettingsKey(new Counter(['width' => 3] + $config)))->toBe($key)
        ->and(DashboardWidget::getSettingsKey(new Counter(['canonicalMetric' => 'visitors'] + $config)))->not->toBe($key)
        ->and(DashboardWidget::getSettingsKey(new Realtime($config)))->not->toBe($key);
});

it('does not sign the key with the Craft security key', function() {
    $widget = Metrix::$plugin->getWidgets()->getWidgetById($this->editedWidgetId);
    $settings = $widget->getSettings();
    unset($settings['width']);
    $payload = Json::encode([Realtime::class, $widget->sourceId, $widget->getResolvedPeriod(), $settings]);
    $craftHash = hash_hmac('sha256', $payload, Craft::$app->getConfig()->getGeneral()->securityKey);

    expect(DashboardWidget::getSettingsKey($widget))
        ->toMatch('/^[0-9a-f]{16}$/')
        ->not->toBe(substr($craftHash, 0, 16));
});

it('keeps the key out of presets and saved settings', function() {
    // A preset leaves out a widget without a source, so use the saved one, which has a source.
    $widget = Metrix::$plugin->getWidgets()->getWidgetById($this->editedWidgetId);
    $preset = new Preset();
    $preset->setWidgets([$widget->getFrontEndData()]);
    $lists = [$preset->getFrontEndWidgets(), $preset->getSerializedWidgets()];

    foreach ($lists as $widgets) {
        expect($widgets)->toHaveCount(1)
            ->and($widgets[0]['type'])->toBe(Realtime::class)
            ->and($widgets[0]['source'])->toBe($widget->getSource()->handle)
            ->and($widgets[0])->not->toHaveKey('settingsKey');
    }

    expect($widget->getSerializedWidget())->toHaveKey('width')->not->toHaveKey('settingsKey');
});
