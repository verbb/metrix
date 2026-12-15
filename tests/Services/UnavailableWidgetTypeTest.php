<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\helpers\Options;
use verbb\metrix\helpers\Plugin;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\MissingWidget;

it('skips enabled widget types that are no longer available', function() {
    $settings = Metrix::$plugin->getSettings();
    $originalTypes = $settings->enabledWidgetTypes;
    $view = Craft::$app->getView();
    $originalBundles = $view->assetBundles;
    $removedType = 'modules\\removed\\widgets\\Heatmap';

    try {
        // A removed custom widget, a loadable class that isn't a registered widget, and a non-string entry.
        $settings->enabledWidgetTypes = [Counter::class, $removedType, Options::class, null, Line::class];

        expect($settings->getEnabledWidgetTypes())->toBe([Counter::class, Line::class])
            ->and(array_column(Options::getEnabledWidgetTypeOptions(), 'value'))->toBe([Counter::class, Line::class])
            ->and(array_column(Options::getEnabledWidgetTypeSchemaOptions(), 'type'))->toBe([Counter::class, Line::class])
            ->and(Metrix::$plugin->getWidgets()->isAllowedWidgetType($removedType))->toBeFalse()
            ->and(Metrix::$plugin->getWidgets()->createWidget(['type' => $removedType]))->toBeInstanceOf(MissingWidget::class);

        CpRequestContext::activate('metrix/dashboard', 'GET');
        AdminUser::login();
        Plugin::registerPresetsAssets();

        expect((new DashboardController('dashboard', Metrix::$plugin))->actionIndex())->toBeInstanceOf(craft\web\Response::class);
    } finally {
        $settings->enabledWidgetTypes = $originalTypes;
        $view->assetBundles = $originalBundles;
    }
});
