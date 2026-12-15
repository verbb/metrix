<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\periods\LastWeek;
use verbb\metrix\periods\MonthToDate;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\PlotData;

beforeEach(function() {
    $this->plotComparisonCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;

    // Returns 50 for every day inside the requested range, except the skipped dates.
    $this->plotComparisonSource = new class extends Plausible {
        public array $skip = [];

        public function fetchData(WidgetDataInterface $data): array
        {
            $range = $data->period::getCurrentDateRange();
            $rows = [];

            foreach (new DatePeriod((clone $range['start'])->setTime(0, 0), new DateInterval('P1D'), $range['end']) as $day) {
                if (!in_array($day->format('Y-m-d'), $this->skip, true)) {
                    $rows[$day->format('Y-m-d')] = 50;
                }
            }

            return $rows;
        }
    };
    $this->plotComparisonSource->handle = 'plot-comparison-' . bin2hex(random_bytes(8));
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->plotComparisonCacheEnabled;
});

function plotComparisonRows(string $period, Plausible $source): array
{
    $widget = new Line(['metric' => 'visitors']);
    $widget->setSource($source);

    $data = new PlotData([
        'widget' => $widget,
        'source' => $source,
        'period' => $period,
        'metric' => 'visitors',
    ]);

    return array_column($data->getData(true)['comparisonRows'], 1, 0);
}

it('leaves comparison buckets after the to-date previous range empty instead of zero', function() {
    // 8 March 2026 at 15:00 compares with 1-8 February, and February has no 29-31.
    $period = new class extends MonthToDate {
        public static function getDateRange(): array
        {
            return ['start' => new DateTime('2026-03-01 00:00:00'), 'end' => new DateTime('2026-03-08 15:00:00')];
        }
    };
    $this->plotComparisonSource->skip = ['2026-02-03'];

    $rows = plotComparisonRows($period::class, $this->plotComparisonSource);

    expect($rows)->toHaveCount(31)
        ->and($rows['2026-03-01'])->toBe(50)
        ->and($rows['2026-03-08'])->toBe(50)
        // Inside the fetched range with no provider value is still a real zero.
        ->and($rows['2026-03-03'])->toBe(0)
        ->and($rows['2026-03-09'])->toBeNull()
        ->and($rows['2026-03-28'])->toBeNull()
        ->and($rows['2026-03-31'])->toBeNull();
});

it('keeps zero for the last comparison bucket when the previous range ends on a plain date', function() {
    $period = new class extends LastWeek {
        public static function getDateRange(): array
        {
            return ['start' => new DateTime('2026-03-09'), 'end' => new DateTime('2026-03-10')];
        }

        public static function getPreviousDateRange(): array
        {
            return ['start' => new DateTime('2026-03-07'), 'end' => new DateTime('2026-03-08')];
        }
    };
    $this->plotComparisonSource->skip = ['2026-03-07', '2026-03-08'];

    expect(array_values(plotComparisonRows($period::class, $this->plotComparisonSource)))->toBe([0, 0]);
});

it('keeps zero comparison values for complete previous periods', function() {
    $period = new class extends LastWeek {
        public static function getDateRange(): array
        {
            return ['start' => new DateTime('2026-03-09 00:00:00'), 'end' => new DateTime('2026-03-15 23:59:59')];
        }
    };
    $this->plotComparisonSource->skip = ['2026-03-08'];

    $rows = plotComparisonRows($period::class, $this->plotComparisonSource);

    expect(array_values($rows))->toBe([50, 50, 50, 50, 50, 50, 0]);
});
