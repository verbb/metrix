<?php

declare(strict_types=1);

use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Today;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\PlotData;

beforeEach(function() {
    $this->futureBucketCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->futureBucketCacheEnabled;
});

// Charts the hours of the given days. GoatCounter returns 24 hours for each day, with 0 for those without hits.
function futureBucketRows(array $hoursByDay, bool $compare = false): array
{
    $period = new class extends Today {
        public static string $previousName = '';

        public static function previousDisplayName(): string
        {
            return static::$previousName;
        }

        public static function getPreviousDateRange(): array
        {
            return ['start' => new DateTime('2026-03-09 00:00:00'), 'end' => new DateTime('2026-03-09 14:05:00')];
        }

        public static function generatePlotDimensions(WidgetData $widgetData, array $rawData): array
        {
            return array_keys($rawData);
        }
    };
    $period::$previousName = $compare ? 'Previous' : '';

    $responses = [];

    foreach ($compare ? [$hoursByDay, ['2026-03-09' => array_replace(array_fill(0, 24, 0), [2 => 8])]] : [$hoursByDay] as $days) {
        $responses[] = ['stats' => array_map(fn($day, $hours) => ['day' => $day, 'hourly' => $hours], array_keys($days), $days)];
    }

    $source = new GoatCounter(['siteUrl' => 'https://fixture.invalid', 'apiKey' => 'fixture']);
    $source->handle = 'future-bucket-' . bin2hex(random_bytes(8));
    $history = [];
    ProviderHttp::mock($source, $responses, $history);
    $widget = new Line(['metric' => 'visitors']);
    $widget->setSource($source);

    return (new PlotData(['widget' => $widget, 'source' => $source, 'period' => $period::class, 'metric' => 'visitors']))->getData();
}

it('leaves hours that have not started empty when the provider returns 0 for them', function() {
    $yesterday = (new DateTime('yesterday'))->format('Y-m-d');
    $tomorrow = (new DateTime('tomorrow'))->format('Y-m-d');
    $rows = array_column(futureBucketRows([
        $yesterday => array_replace(array_fill(0, 24, 0), [9 => 5]),
        // A provider ahead of Craft's time zone has real figures for hours Craft hasn't reached.
        $tomorrow => array_replace(array_fill(0, 24, 0), [0 => 3, 1 => 4]),
    ])['rows'], 1, 0);

    expect($rows)->toHaveCount(48)
        ->and($rows["$yesterday 08:00:00"])->toBe(0)
        ->and($rows["$yesterday 09:00:00"])->toBe(5)
        ->and($rows["$tomorrow 00:00:00"])->toBe(3)
        ->and($rows["$tomorrow 01:00:00"])->toBe(4)
        ->and(array_filter(array_slice(array_values($rows), 26), fn($value) => $value !== null))->toBe([]);
});

it('leaves comparison hours after the previous range’s end empty when the provider returns 0 for them', function() {
    $data = futureBucketRows(['2026-03-10' => array_fill(0, 24, 1)], true);

    expect(array_column($data['comparisonRows'], 1))->toBe([
        ...array_replace(array_fill(0, 15, 0), [2 => 8]),
        ...array_fill(0, 9, null),
    ]);
});
