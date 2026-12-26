<?php
namespace verbb\metrix\sources;

use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\widgets\Counter;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use DateTime;
use Exception;
use Throwable;

use GuzzleHttp\Client;

class Plausible extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'Plausible');
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'plausible';

    public ?string $apiKey = null;
    public ?string $siteId = null;
    public ?string $baseUrl = 'https://plausible.io/';


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['apiKey', 'siteId', 'baseUrl'], 'required', 'when' => fn($model) => $model->enabled];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['apiKey'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#5046e5';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 45.36 60">
            <path fill="currentColor" d="m45.25,22.6c-1.09,10.46-10.23,18.23-20.75,18.23h-4.05v9.57c0,5.3-4.3,9.6-9.6,9.6H3.36c-1.86,0-3.36-1.5-3.36-3.36v-19.7l5.04-7.07c.91-1.28,2.59-1.76,4.04-1.15l2.87,1.2c1.44.61,3.12.13,4.02-1.15l6.72-9.42c.91-1.27,2.57-1.75,4.01-1.14l5.52,2.32c1.44.61,3.11.13,4.02-1.14l6.46-9.06c2.02,3.56,3.01,7.79,2.55,12.27Z"/>
            <path fill="currentColor" d="m3.29,28.87c.82-1.16,2.02-2.04,3.41-2.31,1.09-.21,2.16-.1,3.15.32l2.86,1.2c.17.07.34.1.52.1.44,0,.85-.21,1.1-.57l6.59-9.24c.82-1.15,2.02-2.04,3.41-2.31,1.08-.21,2.15-.1,3.13.31l5.52,2.32c.17.07.34.11.52.11.44,0,.85-.21,1.1-.57l6.92-9.71C37.83,3.36,31.78,0,24.95,0H3.36C1.5,0,0,1.5,0,3.36v30.13l3.29-4.62Z"/>
        </svg>';
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getSiteId(): ?string
    {
        return App::parseEnv($this->siteId);
    }

    public function getBaseUrl(): ?string
    {
        $baseUrl = App::parseEnv($this->baseUrl);

        return rtrim($baseUrl, '/') . '/';
    }

    public function getEndpointAttributes(): array
    {
        return ['baseUrl'];
    }

    public function fetchAvailableMetrics(): array
    {
        // Hardcoded list of metrics based on Plausible documentation
        $metrics = [
            'visitors' => 'Unique Visitors',
            'pageviews' => 'Page Views',
            'bounce_rate' => 'Bounce Rate',
            'visit_duration' => 'Visit Duration',
            'events' => 'Events',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($metrics), $metrics);
    }

    public function fetchAvailableDimensions(): array
    {
        // Hardcoded list of dimensions based on Plausible documentation
        $dimensions = [
            'visit:source' => 'Source',
            'visit:referrer' => 'Referrer',
            'visit:device' => 'Device',
            'visit:browser' => 'Browser',
            'visit:country' => 'Country',
            'visit:entry_page' => 'Entry Page',
            'visit:exit_page' => 'Exit Page',
            'event:page' => 'Page',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($dimensions), $dimensions);
    }

    public function resolveLegacyDimension(string $value): string
    {
        // Page was offered as `visit:page` before 2.1, and `fetchData()` still requests it as `event:page`.
        return $value === 'visit:page' ? 'event:page' : $value;
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        $intervalDimension = $this->_getIntervalDimension($widgetData);
        $dateRange = $widgetData->period::getCurrentDateRange();
        $metric = $widgetData->metric;

        // Plausible rejects event metrics broken down by session dimensions (entry and exit pages). Its own Entry and
        // Exit pages reports count `visits` (total entrances and exits), so read page views by those pages from that.
        // Events have no session equivalent.
        if ($widgetData->widget::supportsDimensions() && in_array($widgetData->dimension, ['visit:entry_page', 'visit:exit_page'], true)) {
            if ($metric === 'pageviews') {
                $metric = 'visits';
            } elseif ($metric === 'events') {
                $metricLabels = array_column($this->fetchAvailableMetrics(), 'label', 'value');
                $dimensionLabels = array_column($this->fetchAvailableDimensions(), 'label', 'value');

                throw new Exception(Craft::t('metrix', 'Plausible doesn’t report {metric} by {dimension}. Choose one of these metrics instead: {metrics}.', [
                    'metric' => $metricLabels[$metric],
                    'dimension' => $dimensionLabels[$widgetData->dimension],
                    'metrics' => implode(', ', array_diff_key($metricLabels, [$metric => true])),
                ]));
            }
        }

        $payload = [
            'site_id' => $this->getSiteId(),
            'date_range' => $dateRange ? [$dateRange['start']->format(DATE_ATOM), $dateRange['end']->format(DATE_ATOM)] : 'all',
            'metrics' => [$metric],
        ];

        if ($widgetData->widget::supportsDimensions() && $widgetData->dimension) {
            $payload['dimensions'][] = $widgetData->dimension === 'visit:page' ? 'event:page' : $widgetData->dimension;

            // Only the widget's top rows are shown, so ask for those instead of Plausible's 10,000-row default page.
            // The explicit order keeps the limited rows the highest by the widget metric.
            $payload['order_by'] = [[$metric, 'desc']];
            $payload['pagination'] = ['limit' => $widgetData->getRowLimit()];
        } elseif (!$widgetData->widget instanceof Counter) {
            $payload['dimensions'][] = $intervalDimension;
        }

        $this->applyWidgetAnalyticsScope($payload, $widgetData);

        $response = $this->request('POST', 'query', [
            'json' => $payload,
        ]);

        $results = $response['results'] ?? [];

        $data = [];

        foreach ($results as $result) {
            $metric = $result['metrics'][0] ?? null;
            $dimension = $result['dimensions'][0] ?? ($widgetData->widget instanceof Counter ? 'total' : null);

            if ($dimension !== null) {
                $data[$dimension] = $metric;
            }
        }

        return $data;
    }

    public function fetchRealtimeData(WidgetDataInterface $widgetData): array
    {
        $now = new DateTime();
        $payload = [
            'site_id' => $this->getSiteId(),
            'metrics' => ['visitors'],
            'date_range' => [(clone $now)->modify('-5 minutes')->format(DATE_ATOM), $now->format(DATE_ATOM)],
        ];
        $this->applyWidgetAnalyticsScope($payload, $widgetData);
        $response = $this->request('POST', 'query', ['json' => $payload]);

        return [
            Craft::t('metrix', 'Active users') => $response['results'][0]['metrics'][0] ?? 0,
        ];
    }

    public function fetchConnection(): bool
    {
        try {
            $this->request('POST', 'query', [
                'json' => [
                    'site_id' => $this->getSiteId(),
                    'metrics' => ['visitors'],
                    'date_range' => '7d',
                ],
            ]);
        } catch (Throwable $e) {
            self::apiError($this, $e);

            return false;
        }

        return true;
    }

    public function getClient(): Client
    {
        if ($this->_client) {
            return $this->_client;
        }

        return $this->_client = Craft::createGuzzleClient(array_merge([
            'base_uri' => $this->getBaseUrl() . 'api/v2/',
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getApiKey(),
                'Accept' => 'application/json',
            ],
        ], ProviderUrl::requestOptions($this->getBaseUrl())));
    }

    public function supportsAnalyticsScope(): bool
    {
        return true;
    }

    public function applyAnalyticsScope(array &$request, AnalyticsScope $scope): void
    {
        $filters = $request['filters'] ?? [];

        // Plausible site_id is already a domain — path filters are the useful View scope.
        if ($path = $scope->getResolvedPathPrefix()) {
            $match = $scope->getPathMatch();

            if ($match === AnalyticsScope::MATCH_EXACT) {
                $filters[] = ['is', 'event:page', [$path]];
            } elseif ($match === AnalyticsScope::MATCH_CONTAINS) {
                $filters[] = ['contains', 'event:page', [$path]];
            } else {
                // begins_with — Stats API `matches` with a anchored regex (not substring contains).
                // Craft site paths end at a segment boundary, so `/de` doesn't also match `/design`.
                $boundary = $scope->isPathSegmentMatch() ? '(\/|$)' : '';
                $filters[] = ['matches', 'event:page', ['^' . preg_quote($path, '/') . $boundary]];
            }
        }

        if ($filters !== []) {
            $request['filters'] = $filters;
        }
    }


    // Protected Methods
    // =========================================================================

    protected function getCanonicalMetricMap(): array
    {
        return [
            'visitors' => 'visitors',
            'pageviews' => 'pageviews',
            'bounce_rate' => 'bounce_rate',
            'avg_duration' => 'visit_duration',
            'events' => 'events',
        ];
    }

    protected function getCanonicalDimensionMap(): array
    {
        return [
            'page' => 'event:page',
            'entry_page' => 'visit:entry_page',
            'source' => 'visit:source',
            'referrer' => 'visit:referrer',
            'country' => 'visit:country',
            'device' => 'visit:device',
            'browser' => 'visit:browser',
        ];
    }


    // Private Methods
    // =========================================================================

    private function _getIntervalDimension(WidgetDataInterface $widgetData): string
    {
        $intervalDimension = $widgetData->period::getIntervalDimension();

        if ($intervalDimension === Period::INTERVAL_HOUR) {
            return 'time:hour';
        }

        if ($intervalDimension === Period::INTERVAL_DAY) {
            return 'time:day';
        }

        if ($intervalDimension === Period::INTERVAL_MONTH) {
            return 'time:month';
        }

        return 'time:day';
    }
}
