<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\periods\Today;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\PlotData;

beforeEach(function() {
    $this->plotCutoffCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->plotCutoffCacheEnabled;
});

// Compares 10 March with 9 March, whose range ends at the given time. The provider returns the whole
// of each day whatever the time, and leaves out the hours without visitors.
function plotCutoffComparison(string $previousEnd): array
{
    $period = new class extends Today {
        public static string $previousEnd = '';

        public static function getDateRange(): array
        {
            return ['start' => new DateTime('2026-03-10 00:00:00'), 'end' => new DateTime('2026-03-10 14:05:00')];
        }

        public static function getPreviousDateRange(): array
        {
            return ['start' => new DateTime('2026-03-09 00:00:00'), 'end' => new DateTime(static::$previousEnd)];
        }
    };
    $period::$previousEnd = $previousEnd;

    $source = new class extends Plausible {
        public function fetchData(WidgetDataInterface $data): array
        {
            $day = $data->period::getCurrentDateRange()['start']->format('Y-m-d');

            return ["$day 07:00:00" => 2, "$day 11:00:00" => 4, "$day 14:00:00" => 5, "$day 16:00:00" => 7, "$day 20:00:00" => 6];
        }
    };
    $source->handle = 'plot-cutoff-' . bin2hex(random_bytes(8));
    $widget = new Line(['metric' => 'visitors']);
    $widget->setSource($source);
    $data = new PlotData(['widget' => $widget, 'source' => $source, 'period' => $period::class, 'metric' => 'visitors']);

    return array_column($data->getData()['comparisonRows'], 1);
}

it('ends the comparison at the previous range’s end when the provider returns the whole day', function() {
    expect(plotCutoffComparison('2026-03-09 14:05:00'))->toBe([
        0, 0, 0, 0, 0, 0, 0, 2, 0, 0, 0, 4, 0, 0, 5,
        null, null, null, null, null, null, null, null, null,
    ]);
});

it('keeps the whole day when a custom period’s previous range ends on a plain date', function() {
    expect(plotCutoffComparison('2026-03-09'))->toBe([
        0, 0, 0, 0, 0, 0, 0, 2, 0, 0, 0, 4, 0, 0, 5, 0, 7, 0, 0, 0, 6, 0, 0, 0,
    ]);
});

it('treats an end in the first second of the day as a time and not a plain date', function() {
    expect(plotCutoffComparison('2026-03-09 00:00:00.500000'))->toBe([0, ...array_fill(0, 23, null)]);
});

it('keeps the whole day when the plain date is in another time zone', function() {
    $timeZone = Craft::$app->getTimeZone();
    Craft::$app->setTimeZone('Australia/Sydney');

    try {
        expect(plotCutoffComparison('2026-03-09 00:00:00 UTC'))->toBe([
            0, 0, 0, 0, 0, 0, 0, 2, 0, 0, 0, 4, 0, 0, 5, 0, 7, 0, 0, 0, 6, 0, 0, 0,
        ]);
    } finally {
        Craft::$app->setTimeZone($timeZone);
    }
});
