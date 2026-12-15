<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\MissingSource;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\Realtime;
use verbb\metrix\widgets\Table;

it('keeps configured sources usable when an enabled provider class is unavailable', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    try {
        $sources = new Sources();
        $source = new Plausible(['name' => 'Missing custom provider', 'handle' => 'missingCustomProvider', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test']);
        expect($sources->saveSource($source))->toBeTrue();
        Craft::$app->getDb()->createCommand()->update('{{%metrix_sources}}', ['type' => 'modules\\unavailable\\Provider'], ['id' => $source->id])->execute();
        $sources = new Sources();
        expect($sources->getSourceById($source->id)->isConfigured())->toBeFalse();
        expect(array_column($sources->getAllConfiguredSources(), 'id'))->not->toContain($source->id);
    } finally {
        $transaction->rollBack();
    }
});

it('explains that a widget source provider is unavailable instead of calling an undefined method', function(string $type) {
    $cacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
    $transaction = Craft::$app->getDb()->beginTransaction();

    try {
        $sources = new Sources();
        $source = new Plausible(['name' => 'Removed provider', 'handle' => 'missingWidgetProvider', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test']);
        expect($sources->saveSource($source))->toBeTrue();
        Craft::$app->getDb()->createCommand()->update('{{%metrix_sources}}', ['type' => 'modules\\unavailable\\Provider'], ['id' => $source->id])->execute();

        $missing = (new Sources())->getSourceById($source->id);
        expect($missing)->toBeInstanceOf(MissingSource::class);

        $widget = new $type(['period' => Last7Days::class, 'canonicalMetric' => 'visitors', 'canonicalDimension' => 'page']);
        $widget->setSource($missing);

        expect(fn() => $widget->getWidgetData())
            ->toThrow(Exception::class, 'The “Removed provider” source can’t load data because its provider isn’t available. Check that the plugin or module that provides it is installed.');
    } finally {
        $transaction->rollBack();
        Metrix::$plugin->getSettings()->enableCache = $cacheEnabled;
    }
})->with([
    'counter' => [Counter::class],
    'line' => [Line::class],
    'table' => [Table::class],
    'realtime' => [Realtime::class],
]);
