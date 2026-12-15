<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\WidgetData;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;
use verbb\metrix\widgets\data\CounterData;
use verbb\metrix\widgets\data\PlotData;

use yii\mutex\Mutex;

beforeEach(function() {
    $this->coalescingCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    $this->coalescingCacheDuration = Metrix::$plugin->getSettings()->cacheDuration;
    $this->coalescingMutex = Craft::$app->get('mutex');
    Metrix::$plugin->getSettings()->enableCache = true;
    Metrix::$plugin->getSettings()->cacheDuration = 'PT10M';

    // Provider calls are counted per period and never leave the process. The
    // count stays private so it doesn't feed the source's cache key.
    $this->coalescingSource = new class extends Umami {
        private array $requests = [];

        public function getRequests(): array
        {
            return $this->requests;
        }

        public function fetchData(WidgetDataInterface $data): array
        {
            $start = $data->period::getCurrentDateRange()['start']->format('Y-m-d');
            $previous = $start === Last30Days::getPreviousDateRange()['start']->format('Y-m-d');
            $this->requests[] = $previous ? 'previous' : 'current';

            return [$start => $previous ? 40 : 50];
        }
    };
    $this->coalescingSource->handle = 'coalescing-' . bin2hex(random_bytes(8));
});

afterEach(function() {
    Craft::$app->set('mutex', $this->coalescingMutex);
    Metrix::$plugin->getSettings()->enableCache = $this->coalescingCacheEnabled;
    Metrix::$plugin->getSettings()->cacheDuration = $this->coalescingCacheDuration;
});

function coalescingWidgetData(string $dataType, Umami $source): WidgetData
{
    $widget = new ($dataType === CounterData::class ? Counter::class : Line::class)([
        'period' => Last30Days::class,
        'metric' => 'visitors',
    ]);
    $widget->setSource($source);

    return new $dataType([
        'widget' => $widget,
        'source' => $source,
        'period' => Last30Days::class,
        'metric' => 'visitors',
        'limit' => $widget->getRowLimit(),
    ]);
}

function coalescingKeys(WidgetData $data): array
{
    return [
        'current' => $data->getCacheKey(),
        'previous' => Last30Days::withDateRange(Last30Days::getPreviousDateRange(), fn() => $data->getCacheKey('previous')),
    ];
}

/**
 * Simulates another process holding each lock: when this request acquires it, the
 * leader has just written its entry, as a waiting follower would observe.
 */
function coalescingLeaderMutex(array $entries, bool $freshGeneration = false): Mutex
{
    return new class($entries, $freshGeneration) extends Mutex {
        public function __construct(private array $entries, private bool $freshGeneration, $config = [])
        {
            parent::__construct($config);
        }

        protected function acquireLock($name, $timeout = 0): bool
        {
            foreach ($this->entries as $key => $value) {
                if ($name === 'metrix:widget-data:' . hash('sha256', serialize($key))) {
                    if ($this->freshGeneration && is_array($value) && array_key_exists('generatedAt', $value)) {
                        $value['generatedAt'] = microtime(true);
                    }

                    Craft::$app->getCache()->set($key, $value, 600);
                }
            }

            return true;
        }

        protected function releaseLock($name): bool
        {
            return true;
        }
    };
}

it('makes one previous-period request for concurrent cold loads', function(string $dataType) {
    $source = $this->coalescingSource;
    $leader = coalescingWidgetData($dataType, $source);
    $keys = coalescingKeys($leader);
    $leaderResult = $leader->getData();
    $cache = Craft::$app->getCache();
    $entries = [
        $keys['current'] => $cache->get($keys['current']),
        $keys['previous'] => $cache->get($keys['previous']),
    ];

    // Three followers arrive while the cache is cold and wait on the leader's locks.
    foreach (range(1, 3) as $i) {
        $cache->delete($keys['current']);
        $cache->delete($keys['previous']);
        Craft::$app->set('mutex', coalescingLeaderMutex($entries));

        $result = coalescingWidgetData($dataType, $source)->getData();

        expect(array_diff_key($result, ['_meta' => true]))->toBe(array_diff_key($leaderResult, ['_meta' => true]));
    }

    expect($source->getRequests())->toBe(['current', 'previous']);
})->with([CounterData::class, PlotData::class]);

it('reuses the leader previous period for concurrent refresh followers', function(string $dataType) {
    $source = $this->coalescingSource;
    coalescingWidgetData($dataType, $source)->getData();
    $leader = coalescingWidgetData($dataType, $source);
    $keys = coalescingKeys($leader);
    $leader->getData(true);
    $cache = Craft::$app->getCache();
    $entries = [
        $keys['current'] => $cache->get($keys['current']),
        $keys['previous'] => $cache->get($keys['previous']),
    ];

    foreach (range(1, 3) as $i) {
        Craft::$app->set('mutex', coalescingLeaderMutex($entries, true));

        $result = coalescingWidgetData($dataType, $source)->getData(true);

        expect($result['_meta']['fromCache'])->toBeTrue();
    }

    expect($source->getRequests())->toBe(['current', 'previous', 'current', 'previous']);
})->with([CounterData::class, PlotData::class]);

it('does not fetch the previous period unlocked after a mutex timeout', function() {
    $source = $this->coalescingSource;
    $warm = coalescingWidgetData(CounterData::class, $source)->getData();

    Craft::$app->set('mutex', new class extends Mutex {
        protected function acquireLock($name, $timeout = 0): bool
        {
            return false;
        }

        protected function releaseLock($name): bool
        {
            return true;
        }
    });

    $refresh = coalescingWidgetData(CounterData::class, $source)->getData(true);

    expect($refresh['rows'])->toBe($warm['rows'])
        ->and($source->getRequests())->toBe(['current', 'previous']);

    $data = coalescingWidgetData(CounterData::class, $source);
    Craft::$app->getCache()->delete(coalescingKeys($data)['previous']);

    expect(fn() => $data->getData())->toThrow(Exception::class, 'The widget data is already being refreshed. Please try again.')
        ->and($source->getRequests())->toBe(['current', 'previous']);
});
