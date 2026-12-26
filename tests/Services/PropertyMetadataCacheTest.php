<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\Source;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\widgets\Counter;
use yii\caching\ArrayCache;

// Mixpanel's event names and Google Analytics' metadata are kept for a day. Every client is a mock, and each source
// instance stands in for a new web request.

beforeEach(function() {
    $this->originalCache = Craft::$app->getCache();
    Craft::$app->set('cache', $this->cache = new class() extends ArrayCache {
        public array $durations = [];

        public function set($key, $value, $duration = null, $dependency = null)
        {
            $this->durations[$key] = $duration;

            return parent::set($key, $value, $duration, $dependency);
        }
    });
    $this->enableCache = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = true;
    $this->projectId = 'property-metadata-' . bin2hex(random_bytes(8));
    $this->cacheKey = 'metrix.mixPanel.metadata.' . $this->projectId;
    $this->mixpanel = function(array $answers, array &$history): MixPanel {
        $source = new MixPanel(['name' => 'Mixpanel', 'projectId' => $this->projectId]);
        ProviderHttp::mock($source, $answers, $history);

        return $source;
    };
    $this->googleAnalytics = function(array $names): GoogleAnalytics {
        $source = new class extends GoogleAnalytics {
            public array $answer = [];
            public int $calls = 0;

            public function request(string $method = 'GET', string $uri = '', array $options = [])
            {
                $this->calls++;

                return $this->answer;
            }
        };
        $source->propertyId = 'properties/' . $this->projectId;
        $source->answer = ['metrics' => array_map(fn($name) => ['apiName' => $name, 'uiName' => $name], $names), 'dimensions' => []];

        return $source;
    };
});

afterEach(function() {
    Craft::$app->set('cache', $this->originalCache);
    Metrix::$plugin->getSettings()->enableCache = $this->enableCache;
});

it('shares an empty Mixpanel list between requests for a minute, then keeps the first one that has events', function() {
    $history = [];

    foreach (range(1, 6) as $i) {
        expect(($this->mixpanel)([[]], $history)->fetchAvailableMetrics())->toBe([]);
    }

    expect($history)->toHaveCount(1)
        ->and($this->cache->durations)->toBe([$this->cacheKey . '.empty' => 60]);

    // A minute later.
    $this->cache->delete($this->cacheKey . '.empty');

    expect(array_column(($this->mixpanel)([['Purchase']], $history)->fetchAvailableMetrics(), 'value'))->toBe(['Purchase'])
        ->and(array_column(($this->mixpanel)([['Signed up']], $history)->fetchAvailableMetrics(), 'value'))->toBe(['Purchase'])
        ->and($history)->toHaveCount(2)
        ->and($this->cache->durations[$this->cacheKey])->toBe(24 * 3600);
});

it('never keeps a failed lookup as a list', function(bool $enableCache, Response $answer, bool $throws) {
    Metrix::$plugin->getSettings()->enableCache = $enableCache;
    $history = [];
    $source = ($this->mixpanel)([$answer], $history);

    if ($throws) {
        expect(fn() => $source->fetchAvailableMetrics())->toThrow(Exception::class);
    } else {
        expect($source->fetchAvailableMetrics())->toBe([]);
    }

    expect($this->cache->durations)->toBe([])
        ->and((new ReflectionProperty(Source::class, '_recentPropertyMetadata'))->getValue($source))->toBe([]);
})->with(['caching on' => [true], 'caching off' => [false]])->with([
    'refused' => [fn() => new Response(429, [], '{"error":"Query rate limit exceeded"}'), true],
    'no list in the answer' => [fn() => new Response(200, [], 'null'), false],
]);

it('doesn’t use an empty Mixpanel list that an earlier version cached', function() {
    Craft::$app->getCache()->set($this->cacheKey, [], 3600);
    $history = [];

    expect(array_column(($this->mixpanel)([['Purchase']], $history)->fetchAvailableMetrics(), 'value'))->toBe(['Purchase']);
});

it('neither reads nor keeps the lists while caching is off', function() {
    Craft::$app->getCache()->set($this->cacheKey, ['Old event'], 3600);
    Metrix::$plugin->getSettings()->enableCache = false;
    $history = [];
    $first = ($this->googleAnalytics)(['activeUsers']);
    $second = ($this->googleAnalytics)(['activeUsers', 'customEvent:score']);

    expect(array_column(($this->mixpanel)([['New event']], $history)->fetchAvailableMetrics(), 'value'))->toBe(['New event'])
        ->and(Craft::$app->getCache()->get($this->cacheKey))->toBe(['Old event'])
        ->and(array_column($first->fetchAvailableMetrics(), 'value'))->toBe(['activeUsers'])
        ->and(array_column($second->fetchAvailableMetrics(), 'value'))->toBe(['activeUsers', 'customEvent:score']);
});

it('asks once for all of a dashboard’s widget names when the list isn’t cached', function(bool $enableCache, array $answer) {
    Metrix::$plugin->getSettings()->enableCache = $enableCache;
    $history = [];
    $source = ($this->mixpanel)([$answer, $answer, $answer], $history);

    foreach (['Purchase', 'Signed up', 'Purchase'] as $metric) {
        $widget = new Counter(['metric' => $metric]);
        $widget->setSource($source);
        $widget->getFrontEndData();
    }

    expect($history)->toHaveCount(1);
})->with([
    'caching off' => [false, ['Purchase', 'Signed up']],
    'an empty list' => [true, []],
]);
