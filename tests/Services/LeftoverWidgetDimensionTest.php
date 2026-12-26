<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\Widget;
use verbb\metrix\helpers\Schema;
use verbb\metrix\models\Preset;
use verbb\metrix\models\View;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\MissingWidget;
use verbb\metrix\widgets\Pie;
use verbb\metrix\widgets\data\DimensionData;

// Has a Dimension field, but doesn't override `supportsDimensions()`.
class LeftoverDimensionTreemap extends Widget
{
    public static function displayName(): string
    {
        return 'Treemap';
    }

    public static function getDataType(): string
    {
        return DimensionData::class;
    }

    public static function getSettingsSchema(): array
    {
        return [Schema::sources(), Schema::periods(), Schema::dimensions(), Schema::metrics()];
    }
}

// Its settings schema can't be read, as when it needs something only the dashboard sets up.
class LeftoverDimensionBrokenSchema extends LeftoverDimensionTreemap
{
    public static function getSettingsSchema(): array
    {
        throw new RuntimeException('The schema is unavailable.');
    }
}

class LeftoverDimensionNoSchema extends Widget
{
    public static function displayName(): string
    {
        return 'No schema';
    }

    public static function getDataType(): string
    {
        return DimensionData::class;
    }
}

// Before 2.4.0, changing a preset's Pie to a Counter stored no dimension but kept the old `canonicalDimension`.

beforeEach(function() {
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->services = [];

    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->services[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }

    expect(Metrix::$plugin->getSources()->saveSource(new Plausible(['name' => 'Leftover source', 'handle' => 'leftoverSource', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test'])))->toBeTrue();

    $this->preset = fn(string $type): Preset => new Preset(['widgets' => [
        ['type' => $type, 'source' => 'leftoverSource', 'canonicalMetric' => 'visitors', 'canonicalDimension' => 'device', 'inheritPeriod' => true, 'width' => 1],
    ]]);

    // Opens the preset in the editor and saves it, without changing its widgets.
    $this->saveAgain = function(Preset $preset): array {
        $preset->setWidgets(json_decode(json_encode($preset->getFrontEndWidgets()), true));

        return $preset->getSerializedWidgets()[0];
    };
});

afterEach(function() {
    $this->transaction->rollBack();

    foreach ($this->services as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
});

it('ignores a leftover dimension, and clears it when the preset is saved again', function() {
    $preset = ($this->preset)(Counter::class);
    $data = $preset->getFrontEndWidgets()[0];

    expect($data['displayTitle'])->toBe('Unique visitors')
        ->and($data['dimension'])->toBeNull()
        ->and($data['dimensionLabel'])->toBeNull()
        ->and($data['canonicalDimension'])->toBeNull()
        ->and(($this->saveAgain)($preset)['canonicalDimension'])->toBeNull();
});

it('ignores a leftover dimension on a widget already on a dashboard', function() {
    $view = new View(['name' => 'Leftover view', 'handle' => 'leftoverView']);
    expect(Metrix::$plugin->getViews()->saveView($view))->toBeTrue();
    $widget = ($this->preset)(Counter::class)->getWidgets()[0];
    $widget->setView($view);
    expect(Metrix::$plugin->getWidgets()->saveWidget($widget))->toBeTrue();
    Metrix::$plugin->set('widgets', new Widgets());

    $stored = Metrix::$plugin->getWidgets()->getWidgetById($widget->id);

    expect($stored->canonicalDimension)->toBe('device')
        ->and($stored->getDisplayTitle())->toBe('Unique visitors');
});

it('keeps the dimension of a widget that uses one', function(string $type) {
    $preset = ($this->preset)($type);

    expect($preset->getFrontEndWidgets()[0]['displayTitle'])->toBe('Device type - Unique visitors')
        ->and(($this->saveAgain)($preset)['canonicalDimension'])->toBe('device');
})->with([Pie::class, LeftoverDimensionTreemap::class]);

it('keeps the dimension of a widget whose class is missing', function() {
    $preset = ($this->preset)('modules\\unavailable\\Breakdown');

    expect($preset->getWidgets()[0])->toBeInstanceOf(MissingWidget::class)
        ->and(($this->saveAgain)($preset)['canonicalDimension'])->toBe('device');
});

it('keeps the dimension of a widget whose settings can’t be read', function(string $type) {
    expect(($this->saveAgain)(($this->preset)($type))['canonicalDimension'])->toBe('device');
})->with([LeftoverDimensionBrokenSchema::class, LeftoverDimensionNoSchema::class]);
