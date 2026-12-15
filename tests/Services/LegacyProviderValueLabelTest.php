<?php

declare(strict_types=1);

use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Table;

// Widgets saved before 2.1 can hold Fathom `visitors` or Plausible `visit:page`, which the adapters still request as
// `visits` and `event:page`, so they need the same labels as the current values.
function legacyLabelWidget(string $type, object $source, array $config): Counter|Table
{
    $widget = new $type($config);
    $widget->setSource($source);

    return $widget;
}

it('labels legacy Fathom Unique Visitors widgets', function() {
    $counter = legacyLabelWidget(Counter::class, new Fathom(), ['metric' => 'visitors']);
    $table = legacyLabelWidget(Table::class, new Fathom(), ['metric' => 'visitors', 'dimension' => 'referrer']);

    expect($counter->getMetricLabel())->toBe('Unique Visitors')
        ->and($counter->getDisplayTitle())->toBe('Unique Visitors')
        ->and($table->getMetricLabel())->toBe('Unique Visitors')
        ->and($table->getDisplayTitle())->toBe('Referrer - Unique Visitors');
});

it('labels legacy Plausible Page widgets', function() {
    $table = legacyLabelWidget(Table::class, new Plausible(), ['metric' => 'pageviews', 'dimension' => 'visit:page']);

    expect($table->getDimensionLabel())->toBe('Page')
        ->and($table->getDisplayTitle())->toBe('Page - Page Views');
});

it('keeps labels for current values and leaves unknown values unlabelled', function() {
    $fathom = legacyLabelWidget(Table::class, new Fathom(), ['metric' => 'visits', 'dimension' => 'page']);
    $plausible = legacyLabelWidget(Table::class, new Plausible(), ['metric' => 'visitors', 'dimension' => 'event:page']);
    $unknown = legacyLabelWidget(Table::class, new Plausible(), ['metric' => 'visits', 'dimension' => 'visit:city']);

    expect($fathom->getDisplayTitle())->toBe('Page - Unique Visitors')
        ->and($plausible->getDisplayTitle())->toBe('Page - Unique Visitors')
        ->and($unknown->getMetricLabel())->toBeNull()
        ->and($unknown->getDimensionLabel())->toBeNull();
});
