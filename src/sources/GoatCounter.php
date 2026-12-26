<?php
namespace verbb\metrix\sources;

use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\widgets\data\PlotData;

use Craft;
use craft\helpers\App;

use DateTime;
use Exception;
use Throwable;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class GoatCounter extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'GoatCounter');
    }


    // Constants
    // =========================================================================

    // The most page history to ask for at once, as pages multiplied by days. It takes about 125 MB to decode.
    private const MAX_HISTORY_DAYS = 100000;


    // Properties
    // =========================================================================

    public static string $providerHandle = 'goat-counter';

    public ?string $siteUrl = null;
    public ?string $apiKey = null;


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['siteUrl', 'apiKey'], 'required', 'when' => fn($model) => $model->enabled];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['apiKey'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#953B39';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M4 18c0-2.5 1.5-4.7 3.7-5.7C6.8 10.8 6 8.5 6 6c0-3.3 2.7-6 6-6s6 2.7 6 6c0 2.5-.8 4.8-1.7 6.3C18.5 13.3 20 15.5 20 18v2H4v-2zm4-10a2 2 0 1 0 4 0 2 2 0 0 0-4 0z"/></svg>';
    }

    public function getSiteUrl(): string
    {
        return rtrim(App::parseEnv($this->siteUrl) ?: '', '/');
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getEndpointAttributes(): array
    {
        return ['siteUrl'];
    }

    public function fetchAvailableMetrics(): array
    {
        $metrics = [
            'pageviews' => 'Page Views',
            'visitors' => 'Unique Visitors',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($metrics), $metrics);
    }

    public function fetchAvailableDimensions(): array
    {
        $dimensions = [
            'pages' => 'Page',
            'toprefs' => 'Referrer',
            'locations' => 'Country',
            'browsers' => 'Browser',
            'systems' => 'Operating System',
            'sizes' => 'Screen Size',
            'languages' => 'Language',
            'campaigns' => 'Campaign',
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

    public function fetchConnection(): bool
    {
        try {
            $this->request('GET', 'api/v0/me');
        } catch (Throwable $e) {
            self::apiError($this, $e);

            return false;
        }

        return true;
    }

    public function request(string $method, string $url, array $options = []): mixed
    {
        try {
            return parent::request($method, $url, $options);
        } catch (ClientException $e) {
            $response = $e->getResponse();
            $reset = $response->getHeaderLine('X-Rate-Limit-Reset');
            $delay = is_numeric($reset) ? max(0, (int)ceil((float)$reset)) : 1;

            if ($response->getStatusCode() !== 429 || $delay > 10) {
                throw $e;
            }

            // A large report may exceed the provider's four requests per second.
            sleep($delay);

            return parent::request($method, $url, $options);
        }
    }

    public function getClient(): Client
    {
        if ($this->_client) {
            return $this->_client;
        }

        return $this->_client = Craft::createGuzzleClient(array_merge([
            'base_uri' => $this->getSiteUrl() . '/',
            'headers' => [
                'Authorization' => 'Bearer ' . $this->getApiKey(),
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ], ProviderUrl::requestOptions($this->getSiteUrl())));
    }


    // Protected Methods
    // =========================================================================

    protected function getCanonicalMetricMap(): array
    {
        return [
            'visitors' => 'visitors',
            'pageviews' => 'pageviews',
        ];
    }

    protected function getCanonicalDimensionMap(): array
    {
        return [
            'page' => 'pages',
            'referrer' => 'toprefs',
            'country' => 'locations',
            'browser' => 'browsers',
            'os' => 'systems',
        ];
    }


    // Private Methods
    // =========================================================================

    private function _fetchCounterData(WidgetDataInterface $widgetData): array
    {
        $response = $this->request('GET', 'api/v0/stats/total', [
            'query' => $this->_getDateQuery($widgetData),
        ]);

        $value = $widgetData->metric === 'pageviews'
            ? ($response['total'] ?? 0)
            : ($response['total'] ?? 0);

        return ['total' => $value];
    }

    private function _fetchPlotData(WidgetDataInterface $widgetData): array
    {
        $response = $this->request('GET', 'api/v0/stats/total', [
            'query' => $this->_getDateQuery($widgetData),
        ]);

        $data = [];

        foreach ($response['stats'] ?? [] as $row) {
            $day = $row['day'] ?? null;

            if (!$day) {
                continue;
            }

            $date = new DateTime($day);

            switch ($widgetData->period::getIntervalDimension()) {
                case Period::INTERVAL_HOUR:
                    foreach ($row['hourly'] ?? [] as $hour => $value) {
                        $data[$date->format('Y-m-d') . sprintf(' %02d:00:00', $hour)] = $value;
                    }

                    break;
                case Period::INTERVAL_MONTH:
                    // GoatCounter 2.7.0 and earlier have no monthly totals, so add up the days.
                    if ($daily = $row['daily'] ?? 0) {
                        $month = $date->format('Y-m-01');
                        $data[$month] = ($data[$month] ?? 0) + $daily;
                    }

                    break;
                default:
                    $data[$date->format('Y-m-d')] = $row['daily'] ?? 0;
            }
        }

        return $data;
    }

    private function _fetchDimensionData(WidgetDataInterface $widgetData): array
    {
        $pages = $widgetData->dimension === 'pages';
        $endpoint = $pages ? 'hits' : $widgetData->dimension;
        $dateQuery = $this->_getDateQuery($widgetData);
        $limit = $widgetData->getRowLimit();
        $offset = 0;
        $pageSize = $pages ? $this->_getHitsPageSize($dateQuery) : 100;
        $excludedPaths = [];
        $data = [];

        do {
            // Let go of the last answer first, so only one is in memory at a time.
            unset($response, $rows, $row);

            $query = array_merge($dateQuery, ['limit' => min($pageSize, $limit - $offset)]);

            if ($pages && $excludedPaths) {
                $query['exclude_paths'] = implode(',', $excludedPaths);
            } elseif (!$pages) {
                $query['offset'] = $offset;
            }

            $response = $this->request('GET', 'api/v0/stats/' . $endpoint, ['query' => $query]);
            $rows = $response[$pages ? 'hits' : 'stats'] ?? [];

            foreach ($rows as $row) {
                $label = $row[$pages ? 'path' : 'name'] ?? null;

                // GoatCounter 2.6.0 and later send each screen size with an ID and an empty name.
                if ($label === '' && $widgetData->dimension === 'sizes') {
                    $label = $row['id'] ?? '';
                }

                if ($label !== null) {
                    // A referrer and a tagged link can share a name. GoatCounter reports them apart by scheme.
                    $data[$label][$row['ref_scheme'] ?? ''] = $row['count'] ?? 0;
                }

                if ($pages && isset($row['path_id'])) {
                    $excludedPaths[] = $row['path_id'];
                }
            }

            $offset += count($rows);
        } while ($rows && ($response['more'] ?? false) && $offset < $limit);

        return array_map('array_sum', $data);
    }

    /**
     * GoatCounter sends every page with 24 numbers for each day of the period, and can't leave them out. A long period
     * with many rows can run PHP out of memory, so ask for fewer pages at a time. This stays at the full 100 up to 1,000
     * days. A 100-row table then needs two requests up to 2,000 days and three up to 2,941 (eight years), which with the one
     * All Time makes for its start date is within the four a second GoatCounter allows.
     */
    private function _getHitsPageSize(array $dateQuery): int
    {
        $days = (new DateTime($dateQuery['start']))->diff(new DateTime($dateQuery['end']))->days + 1;

        return max(1, min(100, intdiv(self::MAX_HISTORY_DAYS, $days)));
    }

    private function _getDateQuery(WidgetDataInterface $widgetData): array
    {
        $dateRange = $widgetData->period::getCurrentDateRange();

        if (!$dateRange) {
            // The current site precedes its child sites in the API response.
            $response = $this->request('GET', 'api/v0/sites');
            $site = $response['sites'][0] ?? [];
            $start = $site['first_hit_at'] ?? $site['created_at'] ?? null;

            if (!$start) {
                throw new Exception(Craft::t('metrix', 'Unable to determine the GoatCounter site’s reporting start date.'));
            }

            $dateRange = ['start' => (new DateTime($start))->setTime(0, 0), 'end' => new DateTime()];
        }

        return [
            'start' => $dateRange['start']->format(DATE_ATOM),
            'end' => $dateRange['end']->format(DATE_ATOM),
        ];
    }
}
