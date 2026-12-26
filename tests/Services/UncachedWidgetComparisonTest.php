<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\periods\Today;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\CounterData;

use yii\caching\TagDependency;

class UncachedComparisonCounter extends Counter
{
    public static function supportsCache(): bool
    {
        return false;
    }
}

class UncachedComparisonLine extends Line
{
    public static function supportsCache(): bool
    {
        return false;
    }
}

beforeEach(function() {
    $settings = Metrix::$plugin->getSettings();
    $this->uncachedCacheEnabled = $settings->enableCache;
    $this->uncachedCacheDuration = $settings->cacheDuration;
    $settings->enableCache = true;
    $settings->cacheDuration = 'PT10M';

    // Both days have the same visits by this time, so the true change is always 0%. The state stays
    // private so it doesn't feed the source's cache key.
    $this->uncachedSource = new class extends Plausible {
        private int $visits = 10;
        private int $requests = 0;

        public function setVisits(int $visits): void
        {
            $this->visits = $visits;
        }

        public function getRequests(): int
        {
            return $this->requests;
        }

        public function fetchData(WidgetDataInterface $data): array
        {
            $this->requests++;

            return [$data->period::getCurrentDateRange()['start']->format('Y-m-d H:00:00') => $this->visits];
        }
    };
    $this->uncachedSource->handle = 'uncached-' . bin2hex(random_bytes(8));
});

afterEach(function() {
    $settings = Metrix::$plugin->getSettings();
    $settings->enableCache = $this->uncachedCacheEnabled;
    $settings->cacheDuration = $this->uncachedCacheDuration;

    TagDependency::invalidate(Craft::$app->getCache(), 'metrix.source.' . $this->uncachedSource->handle);
});

it('fetches the previous period on every load of a widget that turns caching off', function(string $type) {
    $widget = new $type(['period' => Today::class, 'metric' => 'visitors']);
    $widget->setSource($this->uncachedSource);
    $widget->getWidgetData();

    $this->uncachedSource->setVisits(20);
    $data = $widget->getWidgetData();

    expect($this->uncachedSource->getRequests())->toBe(4);

    if ($type === UncachedComparisonCounter::class) {
        expect($data['rows'][0])->toBe([20, 0.0]);
    } else {
        expect($data['comparisonRows'][0][1])->toBe(20);
    }
})->with([UncachedComparisonCounter::class, UncachedComparisonLine::class]);

it('keeps a duration passed to remember() for a widget that turns caching off', function() {
    $widget = new UncachedComparisonCounter(['period' => Today::class, 'metric' => 'visitors']);
    $widget->setSource($this->uncachedSource);
    $data = new CounterData(['widget' => $widget, 'source' => $this->uncachedSource, 'period' => Today::class, 'metric' => 'visitors']);

    expect($data->remember('related', fn() => 'first', 600))->toBe('first')
        ->and($data->remember('related', fn() => 'second', 600))->toBe('first');
});
