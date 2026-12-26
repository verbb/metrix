<?php
namespace verbb\metrix\sources;

use verbb\metrix\Metrix;
use verbb\metrix\base\OAuthSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\widgets\Counter;

use Craft;
use craft\helpers\App;

use DateTime;
use Throwable;

use verbb\auth\helpers\Provider as ProviderHelper;
use verbb\auth\providers\Google as GoogleProvider;

class GoogleAnalytics extends OAuthSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'Google Analytics');
    }

    public static function getOAuthProviderClass(): string
    {
        return GoogleProvider::class;
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'googleAnalytics';

    public ?string $proxyRedirect = null;
    public ?string $accountId = null;
    public ?string $propertyId = null;

    private array $_metadataFailures = [];


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['accountId', 'propertyId'], 'required', 'when' => fn($model) => $model->enabled && $model->isConnected()];

        return $rules;
    }

    public function getPrimaryColor(): ?string
    {
        return ProviderHelper::getPrimaryColor('google');
    }

    public function getIcon(): ?string
    {
        return ProviderHelper::getIcon('google');
    }

    public function getAccountId(): ?string
    {
        return App::parseEnv($this->accountId);
    }

    public function getPropertyId(): ?string
    {
        return App::parseEnv($this->propertyId);
    }

    public function getProxyRedirect(): ?bool
    {
        return App::parseBooleanEnv($this->proxyRedirect);
    }

    public function getRedirectUri(): ?string
    {
        $uri = parent::getRedirectUri();

        // Allow a proxy to our server to forward on the request - just for local dev ease
        if ($this->getProxyRedirect()) {
            return "https://proxy.verbb.io?return=$uri";
        }

        return $uri;
    }

    public function getDefaultScopes(): array
    {
        return [
            'https://www.googleapis.com/auth/userinfo.profile',
            'https://www.googleapis.com/auth/userinfo.email',
            'https://www.googleapis.com/auth/analytics.readonly',
        ];
    }

    public function getAuthorizationUrlOptions(): array
    {
        $options = parent::getAuthorizationUrlOptions();
        $options['access_type'] = 'offline';
        $options['prompt'] = 'consent';

        return $options;
    }

    public function fetchSourceSettings(string $settingsKey): ?array
    {
        try {
            if ($settingsKey === 'accountId' || $settingsKey === 'propertyId') {
                $resource = $settingsKey === 'accountId' ? 'accounts' : 'properties';
                $query = $settingsKey === 'propertyId' ? ['filter' => 'parent:' . $this->getAccountId()] : [];
                $options = [];

                do {
                    $response = $this->request('GET', 'https://analyticsadmin.googleapis.com/v1beta/' . $resource, ['query' => $query]);

                    foreach ($response[$resource] ?? [] as $item) {
                        $options[] = [
                            'label' => $item['displayName'],
                            'value' => $item['name'],
                        ];
                    }

                    $query['pageToken'] = $response['nextPageToken'] ?? null;
                } while ($query['pageToken']);

                usort($options, function($a, $b) {
                    return strcmp($a['label'], $b['label']);
                });

                return $options;
            }
        } catch (Throwable $e) {
            self::apiError($this, $e);
        }

        return parent::fetchSourceSettings($settingsKey);
    }

    // The Data API's date ranges are whole dates in the property's time zone.
    public function supportsPartialDayRanges(): bool
    {
        return false;
    }

    public function hasLocalPropertyList(): bool
    {
        // Nothing is meant to be read from the cache while it's off.
        return Metrix::$plugin->getSettings()->enableCache
            && Craft::$app->getCache()->get('metrix.googleAnalytics.metadata.' . $this->getPropertyId());
    }

    public function fetchAvailableMetrics(): array
    {
        $data = $this->_getPropertyMetadata();

        return array_map(fn($metric) => [
            'label' => $metric['uiName'],
            'value' => $metric['apiName']
        ], $data['metrics'] ?? []);
    }

    public function fetchAvailableDimensions(): array
    {
        $data = $this->_getPropertyMetadata();

        return array_map(fn($dimension) => [
            'label' => $dimension['uiName'],
            'value' => $dimension['apiName']
        ], $data['dimensions'] ?? []);
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        try {
            $intervalDimension = $this->_getIntervalDimension($widgetData);
            $dateRange = $widgetData->period::getCurrentDateRange();

            // An open-ended period, such as "All Time", has no dates, so set a wide date range
            if (!$dateRange) {
                $startDate = $this->_getPropertyCreationDate();
                $endDate = (new DateTime())->format('Y-m-d');
            } else {
                $startDate = $dateRange['start']->format('Y-m-d');
                $endDate = $dateRange['end']->format('Y-m-d');
            }

            $payload = [
                'metrics' => [['name' => $widgetData->metric]],
                'dateRanges' => [[
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                ]],
            ];

            if ($widgetData->widget::supportsDimensions() && $widgetData->dimension) {
                $payload['dimensions'] = [['name' => $widgetData->dimension]];
                $payload['limit'] = $widgetData->getRowLimit();
                $payload['orderBys'] = [['metric' => ['metricName' => $widgetData->metric], 'desc' => true]];
            } elseif (!$widgetData->widget instanceof Counter) {
                $payload['dimensions'] = [['name' => $intervalDimension]];
            }

            $this->applyWidgetAnalyticsScope($payload, $widgetData);

            $response = $this->request('POST', 'https://analyticsdata.googleapis.com/v1beta/' . $this->getPropertyId() . ':runReport', [
                'json' => $payload,
            ]);

            $results = $response['rows'] ?? [];
            $data = [];

            foreach ($results as $result) {
                $metric = $result['metricValues'][0]['value'] ?? null;

                // GA returns every value as a string, but charts and MCP clients expect numbers.
                if (is_numeric($metric)) {
                    $metric += 0;
                }

                // GA returns full-precision fractions, so round to two decimals like the other sources' rates.
                if ($widgetData->metric === 'bounceRate' && is_numeric($metric)) {
                    $metric = round((float)$metric * 100, 2);
                }

                $dimension = $widgetData->widget instanceof Counter
                    ? 'total'
                    : $this->_formatDimension($widgetData, $result['dimensionValues'][0]['value'] ?? null);

                if ($dimension !== null) {
                    $data[$dimension] = $metric;
                }
            }

            return $data;
        } catch (Throwable $e) {
            self::apiError($this, $e);
        }

        return [];
    }

    public function fetchRealtimeData(WidgetDataInterface $widgetData): array
    {
        if ($widgetData->scope?->isActive()) {
            throw new \Exception(Craft::t('metrix', 'Google Analytics realtime does not support hostname or path filters. Use a view without analytics scope and a source for the intended property.'));
        }

        try {
            $payload = [
                'metrics' => [['name' => 'activeUsers']],
                'limit' => 100,
            ];

            $this->applyWidgetAnalyticsScope($payload, $widgetData);

            $response = $this->request('POST', 'https://analyticsdata.googleapis.com/v1beta/' . $this->getPropertyId() . ':runRealtimeReport', [
                'json' => $payload,
            ]);

            $results = $response['rows'] ?? [];

            return [
                Craft::t('metrix', 'Active users') => $results[0]['metricValues'][0]['value'] ?? null,
            ];
        } catch (Throwable $e) {
            self::apiError($this, $e);
        }

        return [];
    }


    // Protected Methods
    // =========================================================================

    public function supportsAnalyticsScope(): bool
    {
        return true;
    }

    public function applyAnalyticsScope(array &$request, AnalyticsScope $scope): void
    {
        $filters = [];

        if ($hostname = $scope->getResolvedHostname()) {
            $filters[] = $this->_dimensionFilter('hostName', $hostname, $scope->getHostnameMatch());
        }

        if ($path = $scope->getResolvedPathPrefix()) {
            // Craft site paths end at a segment boundary, so `/de` doesn't also match `/design`.
            $filters[] = $scope->isPathSegmentMatch()
                ? ['orGroup' => ['expressions' => [
                    $this->_dimensionFilter('pagePath', $path, AnalyticsScope::MATCH_EXACT),
                    $this->_dimensionFilter('pagePath', $path . '/', AnalyticsScope::MATCH_BEGINS_WITH),
                ]]]
                : $this->_dimensionFilter('pagePath', $path, $scope->getPathMatch());
        }

        if ($filters === []) {
            return;
        }

        // Merge with any existing filter as an AND group.
        if (isset($request['dimensionFilter'])) {
            $filters[] = $request['dimensionFilter'];
        }

        $request['dimensionFilter'] = count($filters) === 1
            ? $filters[0]
            : ['andGroup' => ['expressions' => $filters]];
    }

    protected function getCanonicalMetricMap(): array
    {
        return [
            'visitors' => 'activeUsers',
            'pageviews' => 'screenPageViews',
            'sessions' => 'sessions',
            'bounce_rate' => 'bounceRate',
            'avg_duration' => 'averageSessionDuration',
            'events' => 'eventCount',
        ];
    }

    protected function getCanonicalDimensionMap(): array
    {
        return [
            'page' => 'pagePath',
            'entry_page' => 'landingPage',
            'source' => 'sessionSource',
            'referrer' => 'sessionSource',
            'country' => 'country',
            'region' => 'region',
            'device' => 'deviceCategory',
            'browser' => 'browser',
            'os' => 'operatingSystem',
        ];
    }


    // Private Methods
    // =========================================================================

    /**
     * @return array<string, mixed>
     */
    private function _dimensionFilter(string $fieldName, string $value, string $match): array
    {
        $matchType = match ($match) {
            AnalyticsScope::MATCH_EXACT => 'EXACT',
            AnalyticsScope::MATCH_CONTAINS => 'CONTAINS',
            default => 'BEGINS_WITH',
        };

        return [
            'filter' => [
                'fieldName' => $fieldName,
                'stringFilter' => [
                    'matchType' => $matchType,
                    'value' => $value,
                ],
            ],
        ];
    }

    private function _getPropertyMetadata(): array
    {
        $cacheKey = 'metrix.googleAnalytics.metadata.' . $this->getPropertyId();

        // Failures aren't cached, so remember them briefly on this instance. Otherwise every widget label lookup
        // re-sends the same failing request (and logs it again) while the provider is erroring. The short window
        // lets long-running processes such as `craft mcp/serve` look up again once the provider recovers.
        $failure = $this->_metadataFailures[$cacheKey] ?? null;

        if ($failure && time() - $failure['time'] < 60) {
            throw $failure['exception'];
        }

        try {
            return $this->getCachedPropertyMetadata($cacheKey, function() {
                try {
                    $response = $this->request('GET', 'https://analyticsdata.googleapis.com/v1beta/' . $this->getPropertyId() . '/metadata');

                    return $response;
                } catch (Throwable $e) {
                    self::apiError($this, $e);

                    return null; // In case of error, don't cache anything
                }
            });
        } catch (Throwable $e) {
            // A source without a token sends no request, so check again each time in case it has been connected since.
            if (!self::isOAuthReconnectFailure($e)) {
                $this->_metadataFailures[$cacheKey] = ['exception' => $e, 'time' => time()];
            }

            throw $e;
        }
    }

    private function _getPropertyCreationDate(): string
    {
        $defaultStartDate = '2005-01-01'; // Google Analytics earliest possible start date

        try {
            $response = $this->request('GET', 'https://analyticsadmin.googleapis.com/v1beta/' . $this->getPropertyId());

            return $response['createTime'] ? (new DateTime($response['createTime']))->format('Y-m-d') : $defaultStartDate;
        } catch (Throwable $e) {
        }

        return $defaultStartDate;
    }

    private function _getIntervalDimension(WidgetDataInterface $widgetData): string
    {
        $intervalDimension = $widgetData->period::getIntervalDimension();

        if ($intervalDimension === Period::INTERVAL_HOUR) {
            return 'dateHour';
        }

        if ($intervalDimension === Period::INTERVAL_DAY) {
            return 'date';
        }

        if ($intervalDimension === Period::INTERVAL_MONTH) {
            return 'yearMonth';
        }

        return 'date';
    }

    private function _formatDimension(WidgetDataInterface $widgetData, ?string $dimension): ?string
    {
        if ($dimension === null) {
            return null;
        }

        // For plot data, ensure we format the date correctly
        $intervalDimension = $widgetData->period::getIntervalDimension();

        if (!$widgetData->widget::supportsDimensions() || empty($widgetData->dimension)) {
            if ($intervalDimension === Period::INTERVAL_HOUR) {
                // dimension is in YYYYMMDDHH format -> return YYYY-MM-DD HH:MM:SS
                return substr($dimension, 0, 4) . '-' . substr($dimension, 4, 2) . '-' . substr($dimension, 6, 2) . ' ' . substr($dimension, 8, 2) . ':00:00';
            }

            if ($intervalDimension === Period::INTERVAL_DAY) {
                // dimension is in YYYYMMDD format -> return YYYY-MM-DD
                return substr($dimension, 0, 4) . '-' . substr($dimension, 4, 2) . '-' . substr($dimension, 6, 2);
            }

            if ($intervalDimension === Period::INTERVAL_MONTH) {
                // dimension is in YYYYMM format -> return YYYY-MM-DD
                return substr($dimension, 0, 4) . '-' . substr($dimension, 4, 2) . '-01';
            }
        }

        return $dimension;
    }
}
