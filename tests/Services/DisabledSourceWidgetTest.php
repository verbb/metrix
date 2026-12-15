<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\Source;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;

it('stops widgets on a disabled source from calling the provider until it is enabled again', function() {
    $source = new Umami(['name' => 'Marketing site', 'handle' => 'disabledWidgetSource', 'enabled' => false, 'baseUrl' => 'https://api.umami.is/', 'apiKey' => 'fixture', 'websiteId' => 'test']);
    $history = [];
    ProviderHttp::mock($source, [['pageviews' => 12], ['pageviews' => 10]], $history);

    $widget = new Counter(['period' => Last7Days::class, 'metric' => 'pageviews']);
    $widget->setSource($source);
    $message = 'The “Marketing site” source is disabled. Enable it in Sources to load this widget’s data.';

    try {
        $widget->getWidgetData(null, true);
        $error = null;
    } catch (Throwable $e) {
        $error = $e;
    }

    // The dashboard actions and MCP's widget data tool all report the exception through this formatter.
    expect($error)->toBeInstanceOf(Exception::class)
        ->and(Source::formatDashboardExceptionMessage($error))->toBe($message)
        ->and($history)->toBe([]);

    $source->enabled = true;
    $data = $widget->getWidgetData(null, true);

    expect($data['rows'] ?? null)->not->toBeEmpty()
        ->and(count($history))->toBeGreaterThan(0);
});
