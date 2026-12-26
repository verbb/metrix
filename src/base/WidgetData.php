<?php
namespace verbb\metrix\base;

use verbb\metrix\Metrix;
use verbb\metrix\exceptions\WidgetDataLockException;
use verbb\metrix\helpers\Canonical;
use verbb\metrix\models\AnalyticsScope;

use Craft;
use craft\base\Model;

use yii\caching\TagDependency;

use DateTime;
use DateTimeInterface;
use Exception;
use Throwable;

class WidgetData extends Model implements WidgetDataInterface
{
    // Properties
    // =========================================================================

    public ?WidgetInterface $widget = null;
    public ?SourceInterface $source = null;
    public ?string $period = null;
    public ?string $metric = null;
    public ?string $dimension = null;
    public ?int $limit = null;
    public ?AnalyticsScope $scope = null;

    protected bool $refreshCache = false;
    protected ?float $requestStartedAt = null;

    private ?int $_fetchedAt = null;
    private ?int $_fetchedRangeEnd = null;


    // Public Methods
    // =========================================================================

    public function getData(bool $refreshCache = false): array
    {
        if ($this->scope?->mode === AnalyticsScope::MODE_CRAFT_SITE && !$this->scope->getCraftSite()) {
            throw new Exception(Craft::t('metrix', 'The view’s Craft site is unavailable. Edit the view to select an existing site.'));
        }

        $this->refreshCache = $refreshCache;
        $requestStartedAt = microtime(true);
        $this->requestStartedAt = $requestStartedAt;
        $cacheDuration = Metrix::$plugin->getSettings()->getCacheDuration();
        $cacheKey = $this->getCacheKey();

        // Some widgets can define not to be cachable (realtime)
        if ($this->widget && !$this->widget::supportsCache()) {
            $cacheDuration = 1;
        }

        $usesPersistentCache = $cacheDuration > 1;

        $cache = Craft::$app->getCache();

        $fromCache = false;
        $fetchedAt = time();
        $rawData = null;

        // Prefer an envelope that stores provider fetch time with the payload so
        // “Updated …” reflects freshness, not merely delivery time (Astra).
        if ($usesPersistentCache && !$refreshCache) {
            $cached = $cache->get($cacheKey);

            if ($cached !== false) {
                [$rawData, $fetchedAt] = $this->_unwrapCacheEnvelope($cached);
                $fromCache = true;
            }
        }

        if ($rawData === null) {
            $mutex = Craft::$app->getMutex();
            $mutexName = 'metrix:widget-data:' . hash('sha256', serialize($cacheKey));
            $hasLock = $mutex->acquire($mutexName, 10);

            try {
                if (!$hasLock) {
                    $cached = $cache->get($cacheKey);

                    if ($cached !== false) {
                        [$cachedData, $cachedAt, $generatedAt] = $this->_unwrapCacheEnvelope($cached);

                        if ($usesPersistentCache || $generatedAt >= $requestStartedAt) {
                            $rawData = $cachedData;
                            $fetchedAt = $cachedAt;
                            $fromCache = true;
                        }
                    }

                    if ($rawData === null) {
                        throw new WidgetDataLockException(Craft::t('metrix', 'The widget data is already being refreshed. Please try again.'));
                    }
                }

                // A refresh follower accepts the generation produced after its
                // request began, coalescing concurrent refreshes into one fetch.
                if ($hasLock) {
                    $cached = $cache->get($cacheKey);

                    if ($cached !== false) {
                        [$cachedData, $cachedAt, $generatedAt] = $this->_unwrapCacheEnvelope($cached);

                        if (($usesPersistentCache && !$refreshCache) || $generatedAt >= $requestStartedAt) {
                            $rawData = $cachedData;
                            $fetchedAt = $cachedAt;
                            $fromCache = true;
                        }
                    }
                }

                if ($rawData === null) {
                    $rawData = $this->widget->fetchData($this);
                    $fetchedAt = time();

                    // Even when persistent caching is disabled, retain a
                    // one-second coordination envelope for concurrent followers.
                    $cache->set(
                        $cacheKey,
                        [
                            'raw' => $rawData,
                            'fetchedAt' => $fetchedAt,
                            'generatedAt' => microtime(true),
                        ],
                        max(1, $cacheDuration),
                        $this->getCacheDependency(),
                    );
                }
            } finally {
                if ($hasLock) {
                    $mutex->release($mutexName);
                }
            }
        }

        $this->_fetchedAt = $fetchedAt;

        // Always apply `formatData` to the cached raw data
        $formatted = $this->formatData(is_array($rawData) ? $rawData : []);

        return array_merge($formatted, [
            '_meta' => [
                'fetchedAt' => $fetchedAt,
                'fromCache' => $fromCache,
            ],
        ]);
    }

    public function clearCache(): void
    {
        Craft::$app->getCache()->delete($this->getCacheKey());
    }

    public function getCacheKey(string $suffix = ''): string
    {
        $range = $this->period ? $this->period::getCurrentDateRange() : [];
        // Rolling periods must expire at calendar boundaries without bypassing the TTL every second.
        $calendarRange = array_map(fn($date) => $date->format('Y-m-d e'), $range);

        $cacheKey = [
            'metrix',
            get_class($this->widget),
            $this->source?->handle,
            $this->source?->getCacheKey(),
            $this->metric,
            $this->dimension,
            $this->period,
            hash('sha256', serialize($calendarRange)),
            $this->getRowLimit(),
            $this->scope?->cacheKey() ?? 'scope:none',
            // Provider rate values are normalized before caching.
            'v3',
        ];

        if ($suffix !== '') {
            $cacheKey[] = $suffix;
        }

        return implode('.', $cacheKey);
    }

    public function getRowLimit(): int
    {
        if ($this->limit !== null && $this->limit > 0) {
            return min((int)$this->limit, 500);
        }

        return $this->widget?->getRowLimit() ?? 10;
    }

    public function getCacheTags(): array
    {
        $tags = ['metrix'];

        if ($this->source?->handle) {
            $tags[] = 'metrix.source.' . $this->source->handle;
        }

        if ($this->source?->id) {
            $tags[] = 'metrix.source.id.' . $this->source->id;
        }

        $view = $this->widget?->getView();

        if ($view?->id) {
            $tags[] = 'metrix.view.id.' . $view->id;
        }

        if ($view?->handle) {
            $tags[] = 'metrix.view.' . $view->handle;
        }

        return $tags;
    }

    public function getCacheDependency(): TagDependency
    {
        return new TagDependency(['tags' => $this->getCacheTags()]);
    }

    /**
     * Cache a related fetch (e.g. previous-period) under the same source tags.
     */
    public function remember(string $suffix, callable $callback, ?int $duration = null): mixed
    {
        // Keep the end of the range this data was fetched for, as it can be earlier than the range's end now.
        // An open-ended range runs up to the fetch.
        $rangeEnd = $this->period ? $this->getPeriodRangeEnd($this->period::getCurrentDateRange()) : null;
        $rangeEnd = $rangeEnd?->getTimestamp() ?? time();

        // Related queries must honour the same cache policy as the main payload, including
        // widgets that define not to be cachable.
        if ($duration === null) {
            $supportsCache = !$this->widget || $this->widget::supportsCache();
            $duration = $supportsCache ? Metrix::$plugin->getSettings()->getCacheDuration() : 1;
        }

        if ($duration <= 1) {
            $data = $callback();

            // Set this after the callback, which can call this method for data of its own.
            $this->_fetchedRangeEnd = $rangeEnd;

            return $data;
        }

        $cache = Craft::$app->getCache();
        $cacheKey = $this->getCacheKey($suffix);
        $requestStartedAt = $this->requestStartedAt ?? microtime(true);

        // A refresh accepts only an entry generated after its request began, like the main payload.
        $cached = $cache->get($cacheKey);

        if ($cached !== false) {
            [$cachedData, , $generatedAt] = $this->_unwrapCacheEnvelope($cached);

            if (!$this->refreshCache || $generatedAt >= $requestStartedAt) {
                $this->_fetchedRangeEnd = $cached['rangeEnd'] ?? $rangeEnd;

                return $cachedData;
            }
        }

        // Coalesce concurrent fetches of the related entry under its own lock, as for the main payload.
        $mutex = Craft::$app->getMutex();
        $mutexName = 'metrix:widget-data:' . hash('sha256', serialize($cacheKey));
        $hasLock = $mutex->acquire($mutexName, 10);

        try {
            $cached = $cache->get($cacheKey);

            if ($cached !== false) {
                [$cachedData, , $generatedAt] = $this->_unwrapCacheEnvelope($cached);

                if (!$hasLock || !$this->refreshCache || $generatedAt >= $requestStartedAt) {
                    $this->_fetchedRangeEnd = $cached['rangeEnd'] ?? $rangeEnd;

                    return $cachedData;
                }
            }

            if (!$hasLock) {
                throw new WidgetDataLockException(Craft::t('metrix', 'The widget data is already being refreshed. Please try again.'));
            }

            $data = $callback();

            $cache->set(
                $cacheKey,
                [
                    'raw' => $data,
                    'fetchedAt' => time(),
                    'generatedAt' => microtime(true),
                    'rangeEnd' => $rangeEnd,
                ],
                $duration,
                $this->getCacheDependency(),
            );

            $this->_fetchedRangeEnd = $rangeEnd;

            return $data;
        } finally {
            if ($hasLock) {
                $mutex->release($mutexName);
            }
        }
    }


    // Protected Methods
    // =========================================================================

    /**
     * When the main payload was fetched, which is earlier than now for cached data.
     */
    protected function getDataFetchedAt(): DateTime
    {
        return (new DateTime())->setTimestamp($this->_fetchedAt ?? time());
    }

    /**
     * The end of the range that the last `remember()` payload was fetched for, or null if there wasn't one.
     */
    protected function getDataRangeEnd(): ?DateTime
    {
        return $this->_fetchedRangeEnd === null ? null : (new DateTime())->setTimestamp($this->_fetchedRangeEnd);
    }

    /**
     * The end of a period's range, or null if it's open-ended. An end of exactly midnight is a plain date
     * from a custom period, so it means the whole day.
     */
    protected function getPeriodRangeEnd(array $range): ?DateTimeInterface
    {
        $end = $range['end'] ?? null;

        if ($end?->format('H:i:s.u') === '00:00:00.000000') {
            return (clone $end)->setTime(23, 59, 59);
        }

        return $end;
    }

    protected function getMetricFormat(string $default): string
    {
        if ($this->source && $this->metric !== null) {
            foreach (Canonical::getMetrics() as $key => $definition) {
                if ($this->source->resolveCanonicalMetric($key) === $this->metric
                    && in_array($definition['type'], ['percentage', 'duration'], true)) {
                    return $definition['type'];
                }
            }
        }

        return $default;
    }

    /**
     * Returns null when the provider no longer keeps the previous period, so the widget can still show the current one.
     */
    protected function fetchPreviousData(WidgetDataInterface $previousWidgetData): ?array
    {
        try {
            return $this->source->fetchData($previousWidgetData);
        } catch (Throwable $e) {
            if ($this->source instanceof Source && $this->source->isRetentionFailure($e)) {
                return null;
            }

            throw $e;
        }
    }

    protected function formatData(array $rawData): array
    {
        return $rawData;
    }


    // Private Methods
    // =========================================================================

    private function _unwrapCacheEnvelope(mixed $cached): array
    {
        if (is_array($cached) && array_key_exists('raw', $cached) && array_key_exists('fetchedAt', $cached)) {
            return [$cached['raw'], (int)$cached['fetchedAt'], (float)($cached['generatedAt'] ?? $cached['fetchedAt'])];
        }

        // Legacy bare payload (pre-envelope) — treat as just-fetched for honesty.
        return [$cached, time(), 0.0];
    }
}
