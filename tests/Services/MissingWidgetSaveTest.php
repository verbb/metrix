<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\Json;
use verbb\metrix\Metrix;
use verbb\metrix\models\View;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\MissingWidget;

// A widget's class can be missing for a while, such as when the module that adds it is turned off.

beforeEach(function() {
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->services = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->services[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    $source = new Plausible(['name' => 'Missing widget source', 'handle' => 'missingWidgetSource', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test']);
    $view = new View(['name' => 'Missing widget view', 'handle' => 'missingWidgetView']);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue()
        ->and(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();

    $widget = new Counter(['canonicalMetric' => 'visitors', 'width' => 2]);
    $widget->setSource($source);
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    $this->widgetId = $widget->id;

    // Stores the row as the given class would have left it, and loads it again.
    $this->store = function(string $type, array $settings): mixed {
        Craft::$app->getDb()->createCommand()->update('{{%metrix_widgets}}', ['type' => $type, 'settings' => Json::encode($settings)], ['id' => $this->widgetId])->execute();
        Metrix::$plugin->set('widgets', new Widgets());

        return Metrix::$plugin->getWidgets()->getWidgetById($this->widgetId);
    };
    $this->row = function(): array {
        $row = (new Query())->select(['type', 'settings'])->from(['{{%metrix_widgets}}'])->where(['id' => $this->widgetId])->one();

        return [$row['type'], Json::decode($row['settings'])];
    };
});

afterEach(function() {
    $this->transaction->rollBack();

    foreach ($this->services as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('keeps the type and settings of a widget whose class is missing', function() {
    $settings = ['canonicalMetric' => 'visitors', 'period' => Last7Days::class, 'inheritPeriod' => false, 'width' => 2, 'title' => 'Sign-ups', 'goal' => 500];
    $widget = ($this->store)('modules\\unavailable\\Goal', $settings);
    expect($widget)->toBeInstanceOf(MissingWidget::class);

    // Changing the width is what the widget's menu on an open dashboard does.
    $widget->width = 3;
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    [$type, $stored] = ($this->row)();

    expect($type)->toBe('modules\\unavailable\\Goal')
        ->and($stored)->toMatchArray([...$settings, 'width' => 3])
        ->and($stored)->not->toHaveKey('expectedType')
        ->and($stored)->not->toHaveKey('errorMessage')
        ->and($stored)->not->toHaveKey('settings');
});

it('can still save a widget that was stored as missing before its type was kept', function() {
    $widget = ($this->store)(MissingWidget::class, ['goal' => 500]);

    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    [$type, $stored] = ($this->row)();

    expect($type)->toBe(MissingWidget::class)
        ->and($stored['goal'])->toBe(500);
});

it('stores a widget whose class is available as before', function() {
    $widget = ($this->store)(Counter::class, ['canonicalMetric' => 'visitors', 'width' => 2, 'title' => 'Visitors']);

    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    [$type, $stored] = ($this->row)();

    expect($type)->toBe(Counter::class)
        ->and($stored)->toEqual($widget->getSettings());
});
