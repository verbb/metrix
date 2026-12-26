<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\periods\Today;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\PlotData;

use yii\caching\TagDependency;

// The period under test compares yesterday with the day before, so no hour depends on when the test runs.
class CachedPlotCutoffPeriod extends Today
{
    public static string $previousTime = '';

    public static function getDateRange(): array
    {
        return ['start' => new DateTime('yesterday 00:00:00'), 'end' => new DateTime('yesterday 23:59:59')];
    }

    public static function getPreviousDateRange(): array
    {
        return ['start' => new DateTime('-2 days 00:00:00'), 'end' => new DateTime('-2 days ' . static::$previousTime)];
    }
}

beforeEach(function() {
    $settings = Metrix::$plugin->getSettings();
    $this->cachedPlotEnabled = $settings->enableCache;
    $this->cachedPlotDuration = $settings->cacheDuration;
    $settings->enableCache = true;
    $settings->cacheDuration = 'PT12H';

    // Returns the hours up to 9:00, except a quiet 03:00.
    $this->cachedPlotSource = new class extends Plausible {
        private int $requests = 0;
        private bool $hasLookup = false;

        public function getRequests(): int
        {
            return $this->requests;
        }

        public function setHasLookup(bool $hasLookup): void
        {
            $this->hasLookup = $hasLookup;
        }

        public function fetchData(WidgetDataInterface $data): array
        {
            $this->requests++;

            // A custom source can cache data of its own, such as the account's settings, for longer than the figures.
            if ($this->hasLookup) {
                $data->remember('lookup', fn() => [], 86400);
            }

            $day = $data->period::getCurrentDateRange()['start']->format('Y-m-d');
            $rows = [];

            foreach ([0, 1, 2, 4, 5, 6, 7, 8, 9] as $hour) {
                $rows[sprintf('%s %02d:00:00', $day, $hour)] = 10;
            }

            return $rows;
        }
    };
    $this->cachedPlotSource->handle = 'cached-plot-' . bin2hex(random_bytes(8));
    $widget = new Line(['metric' => 'visitors']);
    $widget->setSource($this->cachedPlotSource);
    $this->cachedPlotData = new PlotData([
        'widget' => $widget,
        'source' => $this->cachedPlotSource,
        'period' => CachedPlotCutoffPeriod::class,
        'metric' => 'visitors',
    ]);
});

afterEach(function() {
    $settings = Metrix::$plugin->getSettings();
    $settings->enableCache = $this->cachedPlotEnabled;
    $settings->cacheDuration = $this->cachedPlotDuration;

    TagDependency::invalidate(Craft::$app->getCache(), 'metrix.source.' . $this->cachedPlotSource->handle);
});

$upToNine = [10, 10, 10, 0, 10, 10, 10, 10, 10, 10];

it('leaves hours after cached data was fetched empty on both lines', function() use ($upToNine) {
    CachedPlotCutoffPeriod::$previousTime = '09:05:00';
    $this->cachedPlotData->getData();

    // Make the current entry one that was fetched at 09:05, then load the chart five hours later.
    $cache = Craft::$app->getCache();
    $key = $this->cachedPlotData->getCacheKey();
    $cache->set($key, ['fetchedAt' => strtotime('yesterday 09:05:00')] + $cache->get($key), 600);
    CachedPlotCutoffPeriod::$previousTime = '14:05:00';
    $data = $this->cachedPlotData->getData();
    $expected = [...$upToNine, ...array_fill(0, 14, null)];

    expect($this->cachedPlotSource->getRequests())->toBe(2)
        ->and(array_column($data['rows'], 1))->toBe($expected)
        ->and(array_column($data['comparisonRows'], 1))->toBe($expected);

    // The two entries can be fetched at different times, so each line has its own end.
    $cache->set($key, ['fetchedAt' => strtotime('yesterday 11:05:00')] + $cache->get($key), 600);
    $data = $this->cachedPlotData->getData();

    expect(array_column($data['rows'], 1))->toBe([...$upToNine, 0, 0, ...array_fill(0, 12, null)])
        ->and(array_column($data['comparisonRows'], 1))->toBe($expected);
});

it('keeps zero for every quiet hour of a complete previous period loaded from the cache', function() use ($upToNine) {
    CachedPlotCutoffPeriod::$previousTime = '23:59:59';
    $this->cachedPlotData->getData();
    $data = $this->cachedPlotData->getData();
    $expected = [...$upToNine, ...array_fill(0, 14, 0)];

    expect($this->cachedPlotSource->getRequests())->toBe(2)
        ->and(array_column($data['rows'], 1))->toBe($expected)
        ->and(array_column($data['comparisonRows'], 1))->toBe($expected);
});

it('uses its own range’s end when the source caches a lookup of its own', function(bool $enableCache) use ($upToNine) {
    // Cache the lookup at 05:05, then load the chart at 09:05.
    CachedPlotCutoffPeriod::$previousTime = '05:05:00';
    CachedPlotCutoffPeriod::withDateRange(
        CachedPlotCutoffPeriod::getPreviousDateRange(),
        fn() => $this->cachedPlotData->remember('lookup', fn() => [], 86400),
    );

    Metrix::$plugin->getSettings()->enableCache = $enableCache;
    $this->cachedPlotSource->setHasLookup(true);
    CachedPlotCutoffPeriod::$previousTime = '09:05:00';
    $data = $this->cachedPlotData->getData();

    expect(array_column($data['comparisonRows'], 1))->toBe([...$upToNine, ...array_fill(0, 14, null)]);
})->with(['cached' => true, 'not cached' => false]);
