<?php
namespace verbb\metrix\sources;

use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\widgets\data\PlotData;

use Craft;
use craft\helpers\App;

use Exception;
use Throwable;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class Umami extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'Umami');
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'umami';

    public ?string $baseUrl = 'https://api.umami.is/';
    public ?string $websiteId = null;
    public ?string $apiKey = null;
    public ?string $username = null;
    public ?string $password = null;


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['baseUrl', 'websiteId'], 'required', 'when' => fn($model) => $model->enabled];
        $rules[] = [['apiKey'], 'required', 'when' => fn($model) => $model->enabled && !$model->username && !$model->password];
        $rules[] = [['username', 'password'], 'required', 'when' => fn($model) => $model->enabled && !$model->apiKey];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['apiKey', 'username', 'password'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#212121';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15v-4H8l4-7v4h3l-4 7z"/></svg>';
    }

    public function getBaseUrl(): string
    {
        $url = rtrim(App::parseEnv($this->baseUrl) ?: 'https://api.umami.is', '/');

        if (parse_url($url, PHP_URL_HOST) === 'api.umami.is' && !parse_url($url, PHP_URL_PATH)) {
            $url .= '/v1';
        }

        return $url . '/';
    }

    public function getWebsiteId(): ?string
    {
        return App::parseEnv($this->websiteId);
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getUsername(): ?string
    {
        return App::parseEnv($this->username);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getEndpointAttributes(): array
    {
        return ['baseUrl'];
    }

    public function fetchSourceSettings(string $settingsKey): ?array
    {
        try {
            if ($settingsKey === 'websiteId') {
                $options = [];
                $response = $this->request('GET', 'api/websites');
                $websites = $response['data'] ?? $response;

                if (!is_array($websites)) {
                    return [];
                }

                foreach ($websites as $website) {
                    $options[] = [
                        'label' => $website['name'] ?? $website['domain'] ?? $website['id'],
                        'value' => $website['id'],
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
            'pageviews' => 'Page Views',
            'visits' => 'Visits',
            'bounces' => 'Bounces',
            'bounce_rate' => 'Bounce Rate',
            'avg_duration' => 'Average Visit Duration',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($metrics), $metrics);
    }

    public function fetchAvailableDimensions(): array
    {
        $dimensions = [
            'path' => 'Page',
            'entry' => 'Entry Page',
            'referrer' => 'Referrer',
            'channel' => 'Traffic Channel',
            'country' => 'Country',
            'region' => 'Region',
            'browser' => 'Browser',
            'os' => 'Operating System',
            'device' => 'Device',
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
        $response = $this->request('GET', 'api/websites/' . $this->getWebsiteId() . '/active');

        return [
            Craft::t('metrix', 'Active visitors') => $response['visitors'] ?? 0,
        ];
    }

    public function fetchConnection(): bool
    {
        try {
            [$startAt, $endAt] = $this->_getTimestampRange(null);

            $stats = $this->request('GET', 'api/websites/' . $this->getWebsiteId() . '/stats', [
                'query' => [
                    'startAt' => $startAt,
                    'endAt' => $endAt,
                ],
            ]);
        } catch (Throwable $e) {
            self::apiError($this, $e);

            return false;
        }

        // Umami lets an admin read stats for any ID, so one that doesn't exist looks like a website with no traffic.
        if (is_array($stats) && empty($stats['pageviews']) && empty($stats['visitors']) && empty($stats['visits']) && $this->_isMissingWebsite()) {
            throw new Exception(Craft::t('metrix', 'Umami doesn’t have a website with this Website ID. Check the ID and connect again.'));
        }

        return true;
    }

    public function request(string $method, string $url, array $options = []): mixed
    {
        if (parse_url($this->getBaseUrl(), PHP_URL_HOST) === 'api.umami.is' && str_starts_with($url, 'api/')) {
            $url = substr($url, 4);
        }

        $options['headers'] = array_merge($options['headers'] ?? [], [
            'Authorization' => 'Bearer ' . $this->_getBearerToken(),
            'Accept' => 'application/json',
        ]);

        try {
            return parent::request($method, $url, $options);
        } catch (ClientException $e) {
            if ($e->getResponse()->getStatusCode() !== 401 || $this->getApiKey()) {
                throw $e;
            }

            $this->setSettingCache(['authToken' => null, 'authTokenExpires' => null]);
            $options['headers']['Authorization'] = 'Bearer ' . $this->_getBearerToken();

            return parent::request($method, $url, $options);
        }
    }

    public function getClient(): Client
    {
        if ($this->_client) {
            return $this->_client;
        }

        return $this->_client = Craft::createGuzzleClient(array_merge([
            'base_uri' => $this->getBaseUrl(),
        ], ProviderUrl::requestOptions($this->getBaseUrl())));
    }


    // Protected Methods
    // =========================================================================

    protected function getCanonicalMetricMap(): array
    {
        return [
            'visitors' => 'visitors',
            'pageviews' => 'pageviews',
            'sessions' => 'visits',
            'bounce_rate' => 'bounce_rate',
            'avg_duration' => 'avg_duration',
        ];
    }

    protected function getCanonicalDimensionMap(): array
    {
        return [
            'page' => 'path',
            'entry_page' => 'entry',
            'source' => 'channel',
            'referrer' => 'referrer',
            'country' => 'country',
            'region' => 'region',
            'device' => 'device',
            'browser' => 'browser',
            'os' => 'os',
        ];
    }


    // Private Methods
    // =========================================================================

    private function _fetchCounterData(WidgetDataInterface $widgetData): array
    {
        [$startAt, $endAt] = $this->_getTimestampRange($widgetData);

        $response = $this->request('GET', 'api/websites/' . $this->getWebsiteId() . '/stats', [
            'query' => [
                'startAt' => $startAt,
                'endAt' => $endAt,
            ],
        ]);

        $value = $this->_extractMetricValue($response, $widgetData->metric);

        return ['total' => $value];
    }

    private function _fetchPlotData(WidgetDataInterface $widgetData): array
    {
        // Umami's `pageviews` endpoint only returns page view and session series, and its sessions are
        // unique visitors, not visits. Other metrics have no time series, so fail clearly rather than
        // charting a different metric under their label.
        $seriesKey = match ($widgetData->metric) {
            'pageviews' => 'pageviews',
            'visitors' => 'sessions',
            default => throw new Exception(Craft::t('metrix', 'Umami can’t chart this metric over time. Use a Counter or Table widget for it instead.')),
        };

        [$startAt, $endAt] = $this->_getTimestampRange($widgetData);

        $response = $this->request('GET', 'api/websites/' . $this->getWebsiteId() . '/pageviews', [
            'query' => [
                'startAt' => $startAt,
                'endAt' => $endAt,
                'unit' => $this->_getUnit($widgetData),
                'timezone' => Craft::$app->getTimeZone(),
            ],
        ]);

        $points = $response[$seriesKey] ?? [];

        if ($points && $this->_isCoarserUnit($points, $widgetData, $endAt - $startAt)) {
            throw new Exception($this->_getUnit($widgetData) === 'hour'
                ? Craft::t('metrix', 'Umami can’t chart a period this long by hour. Choose a shorter period, or one that’s grouped by day.')
                : Craft::t('metrix', 'Umami can’t chart a period this long by day. Choose a shorter period, or one that’s grouped by month.'));
        }

        $data = [];

        foreach ($points as $point) {
            $timestamp = $point['x'] ?? null;

            if (!$timestamp) {
                continue;
            }

            $key = $this->_normalizeTimestampKey($timestamp, $widgetData);
            $data[$key] = $point['y'] ?? 0;
        }

        return $data;
    }

    /**
     * Whether Umami answered with totals for a longer unit than the one we asked for. It does that without saying so when
     * a range is too long for the unit, and dates each total at its start, so it would read as one hour's or one day's
     * figure. The limit depends on the Umami version, so this looks at the points. Hourly points all at midnight are
     * totals for a day or longer, and daily points all on the 1st are totals for a month or longer. Umami 3.0.0
     * has the lowest limits, and keeps the unit under 49 hours by hour or 180 days by day, so those are left alone.
     */
    private function _isCoarserUnit(array $points, WidgetDataInterface $widgetData, int $duration): bool
    {
        [$limit, $offset, $first] = match ($this->_getUnit($widgetData)) {
            'hour' => [49 * 3600, 11, '00'],
            'day' => [180 * 86400, 8, '01'],
            default => [null, null, null],
        };

        if ($limit === null || $duration < $limit * 1000) {
            return false;
        }

        // Read the label as Umami wrote it, such as `2026-12-01 00:00:00` or `2026-12-01T00:00:00Z`.
        return !array_filter($points, fn($point) => substr($point['x'] ?? '', $offset, 2) !== $first);
    }

    private function _fetchDimensionData(WidgetDataInterface $widgetData): array
    {
        [$startAt, $endAt] = $this->_getTimestampRange($widgetData);

        $response = $this->request('GET', 'api/websites/' . $this->getWebsiteId() . '/metrics/expanded', [
            'query' => [
                'startAt' => $startAt,
                'endAt' => $endAt,
                'type' => $widgetData->dimension,
                'limit' => 500,
            ],
        ]);

        $data = [];

        foreach ($response as $row) {
            $name = $row['name'] ?? null;

            if ($name === null) {
                continue;
            }

            $data[$name] = $this->_extractMetricValue($row, $widgetData->metric);
        }

        // Umami 3.5.1 always sends 0 for bounces and time by page, entry page or referrer. Umami 3.0.0 counts a visit
        // with one view as a bounce and times the others, so visits with neither have no real figures.
        if (
            in_array($widgetData->dimension, ['path', 'entry', 'referrer'], true)
            && in_array($widgetData->metric, ['bounces', 'bounce_rate', 'avg_duration'], true)
            && array_sum(array_column($response, 'visits'))
            && !array_sum(array_column($response, 'bounces'))
            && !array_sum(array_column($response, 'totaltime'))
        ) {
            $metricLabels = array_column($this->fetchAvailableMetrics(), 'label', 'value');
            $dimensionLabels = array_column($this->fetchAvailableDimensions(), 'label', 'value');

            throw new Exception(Craft::t('metrix', 'Umami doesn’t report {metric} by {dimension}. Choose one of these metrics instead: {metrics}.', [
                'metric' => $metricLabels[$widgetData->metric],
                'dimension' => $dimensionLabels[$widgetData->dimension],
                'metrics' => implode(', ', [$metricLabels['visitors'], $metricLabels['pageviews'], $metricLabels['visits']]),
            ]));
        }

        return $data;
    }

    private function _getBearerToken(): string
    {
        if ($apiKey = $this->getApiKey()) {
            return $apiKey;
        }

        $cachedToken = $this->getSettingCache('authToken');
        $cachedExpiry = (int)($this->getSettingCache('authTokenExpires') ?? 0);

        if ($cachedToken && $cachedExpiry > time() + 60) {
            return $cachedToken;
        }

        $payload = parent::request('POST', 'api/auth/login', [
            'headers' => ['Accept' => 'application/json'],
            'json' => [
                'username' => $this->getUsername(),
                'password' => $this->getPassword(),
            ],
        ]);

        $token = $payload['token'] ?? null;

        if (!$token) {
            throw new Exception(Craft::t('metrix', 'Unable to authenticate with Umami.'));
        }

        // Self-hosted JWTs vary; cache for one hour and refresh on 401 during requests.
        $this->setSettingCache([
            'authToken' => $token,
            'authTokenExpires' => time() + 3600,
        ]);

        return $token;
    }

    /**
     * Whether Umami has nothing with the source's Website ID. Umami also keeps stats for its Links and Pixels under
     * their own IDs, so those count too. Umami answers `null` for an ID it doesn't know. An error doesn't prove
     * anything, because an account that can read the stats might not be allowed to look up all three.
     */
    private function _isMissingWebsite(): bool
    {
        foreach (['websites', 'links', 'pixels'] as $type) {
            try {
                if ($this->request('GET', 'api/' . $type . '/' . $this->getWebsiteId()) !== null) {
                    return false;
                }
            } catch (Throwable) {
                return false;
            }
        }

        return true;
    }

    private function _getTimestampRange(?WidgetDataInterface $widgetData): array
    {
        if ($widgetData) {
            $dateRange = $widgetData->period::getCurrentDateRange();

            if (!$dateRange) {
                $history = $this->request('GET', 'api/websites/' . $this->getWebsiteId() . '/daterange');
                $dateRange = [
                    'start' => new \DateTime($history['startDate'] ?? 'now'),
                    'end' => new \DateTime(),
                ];
            }
        } else {
            $dateRange = [
                'start' => new \DateTime('-7 days'),
                'end' => new \DateTime(),
            ];
        }

        return [
            $dateRange['start']->getTimestamp() * 1000,
            $dateRange['end']->getTimestamp() * 1000,
        ];
    }

    private function _getUnit(WidgetDataInterface $widgetData): string
    {
        return match ($widgetData->period::getIntervalDimension()) {
            Period::INTERVAL_HOUR => 'hour',
            Period::INTERVAL_MONTH => 'month',
            Period::INTERVAL_YEAR => 'year',
            default => 'day',
        };
    }

    private function _normalizeTimestampKey(string $timestamp, WidgetDataInterface $widgetData): string
    {
        // Umami's buckets are already in the time zone we asked for. From 3.4.0 it still ends them with a `Z`, so
        // use the date and time as written instead of converting them from UTC.
        $date = new \DateTime($timestamp);

        return match ($widgetData->period::getIntervalDimension()) {
            Period::INTERVAL_HOUR => $date->format('Y-m-d H:00:00'),
            Period::INTERVAL_MONTH => $date->format('Y-m-01'),
            Period::INTERVAL_YEAR => $date->format('Y-01-01'),
            default => $date->format('Y-m-d'),
        };
    }

    private function _extractMetricValue(array $response, string $metric): float|int
    {
        return match ($metric) {
            'bounce_rate' => $this->_calculateBounceRate($response),
            'avg_duration' => $this->_calculateAverageDuration($response),
            default => (float)($response[$metric] ?? 0),
        };
    }

    private function _calculateBounceRate(array $response): float
    {
        $visits = (float)($response['visits'] ?? 0);
        $bounces = (float)($response['bounces'] ?? 0);

        if (!$visits) {
            return 0.0;
        }

        return round(($bounces / $visits) * 100, 2);
    }

    private function _calculateAverageDuration(array $response): float
    {
        $visits = (float)($response['visits'] ?? 0);
        $totalTime = (float)($response['totaltime'] ?? 0);

        if (!$visits) {
            return 0.0;
        }

        return round($totalTime / $visits);
    }
}
