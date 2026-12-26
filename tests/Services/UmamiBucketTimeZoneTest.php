<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\periods\Last12Months;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Line;

beforeEach(function() {
    $this->umamiTimeZone = Craft::$app->getTimeZone();
});

afterEach(function() {
    Craft::$app->setTimeZone($this->umamiTimeZone);
});

// Umami 3.4.0 and later end each bucket's local time with a `Z`. Earlier releases don't.
it('reads Umami buckets as local time whichever way they are written', function(string $timeZone, string $period, string $timestamp, string $expected) {
    Craft::$app->setTimeZone($timeZone);
    $source = new Umami(['apiKey' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['pageviews' => [['x' => $timestamp, 'y' => 12]]]], $history);

    expect($source->fetchData(new WidgetData(['widget' => new Line(), 'period' => $period, 'metric' => 'pageviews'])))->toBe([$expected => 12]);
})->with(['America/New_York', 'Australia/Brisbane', 'UTC'])->with([
    [Last7Days::class, '2026-12-25T00:00:00Z', '2026-12-25'],
    [Last7Days::class, '2026-12-25 00:00:00', '2026-12-25'],
    [Last12Months::class, '2026-12-01T00:00:00Z', '2026-12-01'],
    [Yesterday::class, '2026-12-24T14:00:00Z', '2026-12-24 14:00:00'],
    [Yesterday::class, '2026-12-24 14:00:00', '2026-12-24 14:00:00'],
]);
