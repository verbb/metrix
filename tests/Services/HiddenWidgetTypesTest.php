<?php

declare(strict_types=1);

use craft\web\View as CraftView;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\helpers\Options;
use verbb\metrix\helpers\Plugin;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Realtime;

it('tells the dashboard which views only look empty because their widget types are hidden', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    $settings = Metrix::$plugin->getSettings();
    $originalTypes = $settings->enabledWidgetTypes;
    $originalServices = [];
    $craftView = Craft::$app->getView();
    $originalBundles = $craftView->assetBundles;

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $originalServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    try {
        $source = new Plausible(['name' => 'Hidden types source', 'handle' => 'hiddenTypesSource', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test']);
        expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue();

        $views = [];

        foreach (['hiddenOnly', 'mixed', 'visibleOnly', 'missingType', 'empty'] as $handle) {
            $views[$handle] = new View(['name' => 'Hidden types ' . $handle, 'handle' => 'hiddenTypes' . ucfirst($handle)]);
            expect(Metrix::$plugin->getViews()->saveView($views[$handle]))->toBeTrue();
        }

        $addWidget = function(string $class, string $view) use ($source, $views) {
            $widget = new $class(['canonicalMetric' => 'visitors', 'width' => 1]);
            $widget->setSource($source);
            $widget->setView($views[$view]);
            expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();

            return $widget;
        };

        $addWidget(Realtime::class, 'hiddenOnly');
        $addWidget(Realtime::class, 'hiddenOnly');
        $addWidget(Realtime::class, 'mixed');
        $addWidget(Counter::class, 'mixed');
        $addWidget(Counter::class, 'visibleOnly');
        $removed = $addWidget(Counter::class, 'missingType');

        // A widget whose class has gone, such as one from a module that's been removed.
        Craft::$app->getDb()->createCommand()->update('{{%metrix_widgets}}', ['type' => 'modules\\removed\\widgets\\Heatmap'], ['id' => $removed->id])->execute();
        Metrix::$plugin->set('widgets', new Widgets());

        // Realtime is turned off under Settings → Widgets.
        $settings->enabledWidgetTypes = array_values(array_diff($settings->getEnabledWidgetTypes(), [Realtime::class]));

        $handles = array_map(fn(View $view) => $view->handle, $views);

        expect(Options::getHiddenWidgetTypes(array_values($handles)))->toBe([
            $handles['hiddenOnly'] => ['Realtime'],
            $handles['mixed'] => ['Realtime'],
            $handles['missingType'] => ['Heatmap'],
        ])
            // Views someone can't see are left out.
            ->and(Options::getHiddenWidgetTypes([$handles['mixed']]))->toBe([$handles['mixed'] => ['Realtime']]);

        // The dashboard page passes the list to the app.
        CpRequestContext::activate('metrix/dashboard', 'GET');
        AdminUser::login();
        Craft::$app->getRequest()->setQueryParams(['view' => $handles['hiddenOnly']]);
        Plugin::registerPresetsAssets();
        $craftView->js = [];

        expect((new DashboardController('dashboard', Metrix::$plugin))->actionIndex())->toBeInstanceOf(craft\web\Response::class);

        $script = implode("\n", $craftView->js[CraftView::POS_READY] ?? []);
        preg_match('/new Craft\.Metrix\.Dashboard\((.*)\);/s', $script, $matches);
        $data = json_decode($matches[1] ?? 'null', true);

        expect($data['hiddenWidgetTypes'][$handles['hiddenOnly']] ?? null)->toBe(['Realtime'])
            ->and($data['widgets'] ?? null)->toBe([]);
    } finally {
        $settings->enabledWidgetTypes = $originalTypes;
        $craftView->assetBundles = $originalBundles;
        $transaction->rollBack();

        foreach ($originalServices as $key => $service) {
            Metrix::$plugin->set($key, $service);
        }
    }
});
