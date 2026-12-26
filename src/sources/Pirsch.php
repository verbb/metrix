<?php
namespace verbb\metrix\sources;

use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\widgets\data\PlotData;

use Craft;
use craft\helpers\App;

use DateTime;
use Exception;
use Throwable;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class Pirsch extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'Pirsch');
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'pirsch';

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $domainId = null;


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['clientId', 'clientSecret', 'domainId'], 'required', 'when' => fn($model) => $model->enabled];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['clientId', 'clientSecret'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#1F2937';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 14.5h-2v-6h2v6zm0-8h-2V6h2v2.5z"/></svg>';
    }

    public function getClientId(): ?string
    {
        return App::parseEnv($this->clientId);
    }

    public function getClientSecret(): ?string
    {
        return App::parseEnv($this->clientSecret);
    }

    public function getDomainId(): ?string
    {
        return App::parseEnv($this->domainId);
    }

    public function fetchSourceSettings(string $settingsKey): ?array
    {
        try {
            if ($settingsKey === 'domainId') {
                $options = [];
                $response = $this->request('GET', 'api/v1/domain');

                foreach ($response ?? [] as $domain) {
                    $options[] = [
                        'label' => $domain['display_name'] ?? $domain['hostname'] ?? $domain['id'],
                        'value' => $domain['id'],
                    ];
                }

                usort($options, fn($a, $b) => strcmp($a['label'], $b['label']));

                return $options;
            }
        } catch (Throwable $e) {
            self::apiError($this, $e);
        }

        return parent::fetchSourceSettings($settingsKey);
    }

    public function fetchAvailableMetrics(): array
    {
        $metrics = [
            'visitors' => 'Unique Visitors',
            'views' => 'Page Views',
            'sessions' => 'Sessions',
            'bounce_rate' => 'Bounce Rate',
            'avg_duration' => 'Average Time Spent',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($metrics), $metrics);
    }

    public function fetchAvailableDimensions(): array
    {
        $dimensions = [
            'page' => 'Page',
            'entry_page' => 'Entry Page',
            'referrer' => 'Referrer',
            'country' => 'Country',
            'browser' => 'Browser',
            'os' => 'Operating System',
            'language' => 'Language',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($dimensions), $dimensions);
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        if ($widgetData->widget::supportsDimensions() && $widgetData->dimension) {
            return $this->_fetchDimensionData($widgetData);
        }

        if (is_a($widgetData->widget::getDataType(), PlotData::class, true)) {
            return $this->_fetchPlotData($widgetData);
        }

        return $this->_fetchCounterData($widgetData);
    }

    public function fetchRealtimeData(WidgetDataInterface $widgetData): array
    {
        $response = $this->request('GET', 'api/v1/statistics/active', [
            'query' => [
                'id' => $this->getDomainId(),
                'start' => 300,
            ],
        ]);

        return [
            Craft::t('metrix', 'Active visitors') => $response['visitors'] ?? 0,
        ];
    }

    public function fetchConnection(): bool
    {
        try {
            $this->request('GET', 'api/v1/domain');
        } catch (Throwable $e) {
            self::apiError($this, $e);

            return false;
        }

        return true;
    }

    public function request(string $method, string $url, array $options = []): mixed
    {
        $options['headers'] = array_merge($options['headers'] ?? [], [
            'Authorization' => 'Bearer ' . $this->_getAccessToken(),
            'Accept' => 'application/json',
        ]);

        try {
            return parent::request($method, $url, $options);
        } catch (ClientException $e) {
            if ($e->getResponse()->getStatusCode() !== 401) {
                throw $e;
            }

            $this->setSettingCache(['accessToken' => null, 'accessTokenExpires' => null]);
            $options['headers']['Authorization'] = 'Bearer ' . $this->_getAccessToken();

            return parent::request($method, $url, $options);
        }
    }

    public function getClient(): Client
    {
        if ($this->_client) {
            return $this->_client;
        }

        return $this->_client = Craft::createGuzzleClient([
            'base_uri' => 'https://api.pirsch.io/',
        ]);
    }


    // Protected Methods
    // =========================================================================

    protected function getCanonicalMetricMap(): array
    {
        return [
            'visitors' => 'visitors',
            'pageviews' => 'views',
            'sessions' => 'sessions',
            'bounce_rate' => 'bounce_rate',
            'avg_duration' => 'avg_duration',
        ];
    }

    protected function getCanonicalDimensionMap(): array
    {
        return [
            'page' => 'page',
            'entry_page' => 'entry_page',
            'referrer' => 'referrer',
            'country' => 'country',
            'browser' => 'browser',
            'os' => 'os',
        ];
    }


    // Private Methods
    // =========================================================================

    private function _fetchCounterData(WidgetDataInterface $widgetData): array
    {
        // Pirsch's totals have no duration.
        if ($widgetData->metric === 'avg_duration') {
            return ['total' => $this->_averageSessionDuration($widgetData)];
        }

        $response = $this->request('GET', 'api/v1/statistics/total', [
            'query' => $this->_getFilterQuery($widgetData),
        ]);

        $value = match ($widgetData->metric) {
            'bounce_rate' => round(((float)($response['bounce_rate'] ?? 0)) * 100, 2),
            default => $response[$widgetData->metric] ?? 0,
        };

        return ['total' => $value];
    }

    private function _fetchPlotData(WidgetDataInterface $widgetData): array
    {
        $hourly = $widgetData->period::getIntervalDimension() === Period::INTERVAL_HOUR;

        // Pirsch only reports session durations by day, week, month or year, so every hour would read as 0.
        if ($hourly && $widgetData->metric === 'avg_duration') {
            throw new Exception(Craft::t('metrix', 'Pirsch doesn’t report average visit duration by hour. Choose a longer period, or use a Counter widget for this period.'));
        }

        $endpoint = $widgetData->metric === 'avg_duration'
            ? 'api/v1/statistics/duration/session'
            : ($hourly ? 'api/v1/statistics/hours' : 'api/v1/statistics/visitor');
        $query = array_merge($this->_getFilterQuery($widgetData), ['scale' => $this->_getScale($widgetData)]);
        $queries = [$query];

        // Pirsch's hourly rows only have an hour number, so ask for each date on its own and take the date from the
        // request. Dates that haven't started have no visitors, so leave them out.
        if ($hourly && $query['from'] < $query['to']) {
            $queries = [];
            $lastDate = min($query['to'], (new DateTime())->format('Y-m-d'));

            for ($date = $query['from']; $date <= $lastDate; $date = (new DateTime($date))->modify('+1 day')->format('Y-m-d')) {
                // Each date is a request, and a period with no start would ask for every day since 1970. Seven days can
                // touch eight dates.
                if (count($queries) === 8) {
                    throw new Exception(Craft::t('metrix', 'Hourly charts for Pirsch can cover up to seven days. Choose a shorter period, or one that’s grouped by day.'));
                }

                $queries[] = array_merge($query, ['from' => $date, 'to' => $date]);
            }
        }

        $metricField = $this->_getVisitorMetricField($widgetData->metric);
        $data = [];

        foreach ($queries as $query) {
            $response = $this->request('GET', $endpoint, [
                'query' => $query,
            ]);

            foreach ($response ?? [] as $row) {
                if ($hourly && isset($row['hour'])) {
                    $key = $query['from'] . sprintf(' %02d:00:00', $row['hour']);
                    $data[$key] = $this->_metricValue($row[$metricField] ?? 0, $widgetData->metric);

                    continue;
                }

                $timestamp = $row['day'] ?? $row['week'] ?? $row['month'] ?? $row['year'] ?? null;

                if (!$timestamp) {
                    continue;
                }

                $key = $this->_normalizeTimestampKey($timestamp, $widgetData);
                $data[$key] = $this->_metricValue($row[$metricField] ?? 0, $widgetData->metric);
            }
        }

        return $data;
    }

    private function _fetchDimensionData(WidgetDataInterface $widgetData): array
    {
        $endpoint = match ($widgetData->dimension) {
            'page' => 'api/v1/statistics/page',
            'entry_page' => 'api/v1/statistics/page/entry',
            'referrer' => 'api/v1/statistics/referrer',
            'country' => 'api/v1/statistics/country',
            'browser' => 'api/v1/statistics/browser',
            'os' => 'api/v1/statistics/os',
            'language' => 'api/v1/statistics/language',
            default => 'api/v1/statistics/page',
        };

        $metricField = $this->_getBreakdownMetricField($widgetData->metric, $widgetData->dimension);

        // Reading a field the endpoint doesn't return would show 0 for every row, so explain instead.
        if ($metricField === null) {
            $metricLabels = array_column($this->fetchAvailableMetrics(), 'label', 'value');
            $dimensionLabels = array_column($this->fetchAvailableDimensions(), 'label', 'value');
            $supportedMetrics = array_filter(array_keys($metricLabels), fn($metric) => $this->_getBreakdownMetricField($metric, $widgetData->dimension) !== null);

            throw new Exception(Craft::t('metrix', 'Pirsch doesn’t report {metric} by {dimension}. Choose one of these metrics instead: {metrics}.', [
                'metric' => $metricLabels[$widgetData->metric] ?? $widgetData->metric,
                'dimension' => $dimensionLabels[$widgetData->dimension] ?? $widgetData->dimension,
                'metrics' => implode(', ', array_map(fn($metric) => $metricLabels[$metric], $supportedMetrics)),
            ]));
        }

        $data = [];
        $limit = $widgetData->getRowLimit();
        $offset = 0;
        $rows = [];

        do {
            $pageSize = min(100, $limit - $offset);
            $response = $this->request('GET', $endpoint, [
                'query' => array_merge($this->_getFilterQuery($widgetData), [
                    'limit' => $pageSize,
                    'offset' => $offset,
                    'sort' => $metricField,
                    'direction' => 'desc',
                    'include_title' => false,
                    'include_avg_time_on_page' => $widgetData->metric === 'avg_duration',
                ]),
            ]) ?? [];
            $rows = array_merge($rows, $response);
            $offset += count($response);
        } while (count($response) === $pageSize && $offset < $limit);

        foreach ($rows as $row) {
            $label = $row['path']
                ?? $row['referrer_name']
                ?? $row['referrer']
                ?? $row['country_code']
                ?? $row['browser']
                ?? $row['os']
                ?? $row['language']
                ?? null;

            if ($label === null) {
                continue;
            }

            $data[$label] = $this->_metricValue($row[$metricField] ?? 0, $widgetData->metric);
        }

        return $data;
    }

    private function _getAccessToken(): string
    {
        $cachedToken = $this->getSettingCache('accessToken');
        $cachedExpiry = $this->getSettingCache('accessTokenExpires');

        if ($cachedToken && $cachedExpiry && strtotime($cachedExpiry) > time() + 60) {
            return $cachedToken;
        }

        $payload = parent::request('POST', 'api/v1/token', [
            'headers' => ['Accept' => 'application/json'],
            'json' => [
                'client_id' => $this->getClientId(),
                'client_secret' => $this->getClientSecret(),
            ],
        ]);

        $token = $payload['access_token'] ?? null;
        $expiresAt = $payload['expires_at'] ?? null;

        if (!$token) {
            throw new Exception(Craft::t('metrix', 'Unable to authenticate with Pirsch.'));
        }

        $this->setSettingCache([
            'accessToken' => $token,
            'accessTokenExpires' => $expiresAt,
        ]);

        return $token;
    }

    private function _getFilterQuery(WidgetDataInterface $widgetData): array
    {
        $dateRange = $widgetData->period::getCurrentDateRange();
        $start = $dateRange['start'] ?? null;
        $end = $dateRange['end'] ?? new DateTime();

        $query = [
            'id' => $this->getDomainId(),
            'from' => $start ? $start->format('Y-m-d') : '1970-01-01',
            'to' => $end->format('Y-m-d'),
            'tz' => Craft::$app->getTimeZone(),
        ];

        // `from` and `to` are whole dates. For part of a single day, such as Today's comparison up to the same time
        // yesterday, Pirsch also takes `from_time` and `to_time` (only when `from` and `to` are the same date).
        // An end of exactly midnight is a plain date from a custom period, so it still means the whole day.
        if ($start && $query['from'] === $query['to'] && $end->format('H:i:s') !== '00:00:00' && ($start->format('H:i') !== '00:00' || $end->format('H:i') !== '23:59')) {
            $query['from_time'] = $start->format('H:i');
            $query['to_time'] = $end->format('H:i');
        }

        return $query;
    }

    private function _getScale(WidgetDataInterface $widgetData): string
    {
        return match ($widgetData->period::getIntervalDimension()) {
            Period::INTERVAL_MONTH => 'month',
            Period::INTERVAL_YEAR => 'year',
            default => 'day',
        };
    }

    private function _normalizeTimestampKey(string $timestamp, WidgetDataInterface $widgetData): string
    {
        $date = new DateTime($timestamp);

        return match ($widgetData->period::getIntervalDimension()) {
            Period::INTERVAL_MONTH => $date->format('Y-m-01'),
            Period::INTERVAL_YEAR => $date->format('Y-01-01'),
            default => $date->format('Y-m-d'),
        };
    }

    private function _getVisitorMetricField(string $metric): string
    {
        return match ($metric) {
            'views', 'pageviews' => 'views',
            'sessions' => 'sessions',
            'bounce_rate' => 'bounce_rate',
            'avg_duration' => 'average_time_spent_seconds',
            default => 'visitors',
        };
    }

    /**
     * Each Pirsch statistics endpoint returns its own set of fields (Pirsch API v1). Pages have
     * every metric. Entry pages have no views or bounce rate, but count the sessions that started
     * on each page as `entries`, which are that page's entry page views. Referrers have no views or
     * time spent, and countries, browsers, operating systems and languages only have visitors.
     * Returns null when the dimension's endpoint doesn't report the metric.
     */
    private function _getBreakdownMetricField(string $metric, string $dimension): ?string
    {
        $field = match ($metric) {
            'views', 'pageviews' => 'views',
            'sessions' => 'sessions',
            'bounce_rate' => 'bounce_rate',
            'avg_duration' => 'average_time_spent_seconds',
            default => 'visitors',
        };

        $fields = match ($dimension) {
            'entry_page' => ['visitors' => 'visitors', 'views' => 'entries', 'sessions' => 'sessions', 'average_time_spent_seconds' => 'average_time_spent_seconds'],
            'referrer' => ['visitors' => 'visitors', 'sessions' => 'sessions', 'bounce_rate' => 'bounce_rate'],
            'country', 'browser', 'os', 'language' => ['visitors' => 'visitors'],
            default => null,
        };

        return $fields === null ? $field : ($fields[$field] ?? null);
    }

    private function _metricValue(mixed $value, string $metric): float|int
    {
        $number = is_numeric($value) ? $value + 0 : 0;

        return $metric === 'bounce_rate' ? round($number * 100, 2) : $number;
    }

    /**
     * Average session duration for the period, from the same `duration/session` series as the
     * duration chart. Pirsch averages each bucket over sessions with a non-zero duration only,
     * which leaves out bounced sessions, so each bucket is weighted by its sessions minus bounces
     * from `statistics/visitor`. Weighting by all sessions would over-count high-bounce days.
     */
    private function _averageSessionDuration(WidgetDataInterface $widgetData): float
    {
        $query = array_merge($this->_getFilterQuery($widgetData), ['scale' => $this->_getScale($widgetData)]);
        $durations = $this->request('GET', 'api/v1/statistics/duration/session', ['query' => $query]) ?? [];
        $visitors = $this->request('GET', 'api/v1/statistics/visitor', ['query' => $query]) ?? [];
        $weights = [];

        foreach ($visitors as $row) {
            if ($bucket = $this->_bucketKey($row)) {
                $weights[$bucket] = max(0.0, (float)($row['sessions'] ?? 0) - (float)($row['bounces'] ?? 0));
            }
        }

        $totalSeconds = 0.0;
        $totalWeight = 0.0;

        foreach ($durations as $row) {
            $bucket = $this->_bucketKey($row);
            $weight = $bucket ? ($weights[$bucket] ?? 0.0) : 0.0;

            $totalSeconds += (float)($row['average_time_spent_seconds'] ?? 0) * $weight;
            $totalWeight += $weight;
        }

        if (!$totalWeight) {
            return 0.0;
        }

        return round($totalSeconds / $totalWeight);
    }

    private function _bucketKey(array $row): ?string
    {
        return $row['day'] ?? $row['week'] ?? $row['month'] ?? $row['year'] ?? null;
    }
}
