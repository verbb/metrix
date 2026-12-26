<?php
namespace verbb\metrix\sources;

use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\widgets\data\PlotData;

use Craft;
use craft\helpers\App;

use yii\base\InvalidConfigException;

use Exception;
use Throwable;

use GuzzleHttp\Client;

class SimpleAnalytics extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'Simple Analytics');
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'simple-analytics';

    public ?string $hostname = null;
    public ?string $apiKey = null;
    public ?string $timezone = 'UTC';


    // Public Methods
    // =========================================================================

    public function __construct($config = [])
    {
        // A new source starts on the site's time zone, so Simple Analytics returns days and hours that line up with the
        // periods Metrix builds. A saved source keeps the time zone it stored, including the `UTC` default it was
        // created with.
        if (empty($config['id']) && !array_key_exists('timezone', $config)) {
            // In the control panel, `Craft::$app->getTimeZone()` can be the signed-in user's own preference. The source
            // is for everyone, so read the site's setting the way Craft does.
            $timeZone = Craft::$app->getConfig()->getGeneral()->timezone ?? Craft::$app->getProjectConfig()->get('system.timeZone');
            $config['timezone'] = App::parseEnv($timeZone) ?: Craft::$app->getTimeZone();
        }

        parent::__construct($config);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['hostname'], 'required', 'when' => fn($model) => $model->enabled];
        $rules[] = [['hostname'], function($attribute) {
            if (!$this->_isValidHostname($this->getHostname())) {
                $this->addError($attribute, Craft::t('metrix', 'Enter a valid hostname without a scheme, path, or port.'));
            }
        }, 'skipOnEmpty' => true];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['apiKey'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#FF5533';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 24 24"><path fill="currentColor" d="M3 3h18v4H3V3zm0 6h10v12H3V9zm12 0h6v12h-6V9z"/></svg>';
    }

    public function getHostname(): ?string
    {
        return App::parseEnv($this->hostname);
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getTimezone(): string
    {
        return App::parseEnv($this->timezone) ?: 'UTC';
    }

    // The Stats API's `start` and `end` only take whole dates.
    public function supportsPartialDayRanges(): bool
    {
        return false;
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
            'referrers' => 'Referrer',
            'countries' => 'Country',
            'browser_names' => 'Browser',
            'os_names' => 'Operating System',
            'device_types' => 'Device Type',
            'utm_sources' => 'UTM Source',
            'utm_mediums' => 'UTM Medium',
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
            $this->_fetchStats([
                'fields' => 'pageviews',
                'start' => 'today-7d',
                'end' => 'today',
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

        $headers = [
            'Accept' => 'application/json',
        ];

        if ($apiKey = $this->getApiKey()) {
            $headers['Api-Key'] = $apiKey;
        }

        return $this->_client = Craft::createGuzzleClient([
            'base_uri' => 'https://simpleanalytics.com/',
            'headers' => $headers,
        ]);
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
            'referrer' => 'referrers',
            'source' => 'utm_sources',
            'country' => 'countries',
            'device' => 'device_types',
            'browser' => 'browser_names',
            'os' => 'os_names',
        ];
    }


    // Private Methods
    // =========================================================================

    private function _fetchCounterData(WidgetDataInterface $widgetData): array
    {
        $response = $this->_fetchStats($this->_getBaseQuery($widgetData, [
            'fields' => $widgetData->metric,
        ]));

        return ['total' => $response[$widgetData->metric] ?? 0];
    }

    private function _fetchPlotData(WidgetDataInterface $widgetData): array
    {
        $response = $this->_fetchStats($this->_getBaseQuery($widgetData, [
            'fields' => 'histogram',
            'interval' => $this->_getHistogramInterval($widgetData),
        ]));

        $data = [];

        foreach ($response['histogram'] ?? [] as $row) {
            $date = $row['date'] ?? null;

            if (!$date) {
                continue;
            }

            if (isset($row['hour'])) {
                $date .= sprintf(' %02d:00:00', $row['hour']);
            }

            // A yearly bucket can start on the range's first day, so key it to the year like the plot dimensions.
            if ($widgetData->period::getIntervalDimension() === Period::INTERVAL_YEAR) {
                $date = substr($date, 0, 4) . '-01-01';
            }

            $data[$date] = $row[$widgetData->metric] ?? 0;
        }

        return $data;
    }

    private function _fetchDimensionData(WidgetDataInterface $widgetData): array
    {
        $response = $this->_fetchStats($this->_getBaseQuery($widgetData, [
            'fields' => $widgetData->dimension,
            'limit' => $widgetData->getRowLimit(),
        ]));

        $data = [];
        $rows = $response[$widgetData->dimension] ?? [];

        foreach ($rows as $row) {
            $label = $row['value'] ?? $row['path'] ?? $row['referrer'] ?? $row['country'] ?? null;

            if ($label === null) {
                continue;
            }

            $data[$label] = $row[$widgetData->metric] ?? 0;
        }

        return $data;
    }

    private function _fetchStats(array $query): array
    {
        $hostname = $this->getHostname();

        if (!$this->_isValidHostname($hostname)) {
            throw new InvalidConfigException(Craft::t('metrix', 'Simple Analytics requires a valid hostname.'));
        }

        // Keep the configured website identifier as data beneath the fixed
        // Simple Analytics origin rather than allowing URI resolution.
        $response = $this->request('GET', '/' . rawurlencode($hostname) . '.json', [
            'query' => array_merge([
                'version' => 6,
                'timezone' => $this->getTimezone(),
            ], $query),
        ]);

        if (($response['ok'] ?? true) === false) {
            throw new Exception('Simple Analytics could not provide the requested report. Check the hostname and API key.');
        }

        return $response;
    }

    private function _isValidHostname(?string $hostname): bool
    {
        return $hostname !== null
            && filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private function _getBaseQuery(WidgetDataInterface $widgetData, array $extra = []): array
    {
        $dateRange = $widgetData->period::getCurrentDateRange();

        return array_merge([
            'start' => isset($dateRange['start']) ? $dateRange['start']->format('Y-m-d') : '1970-01-01',
            'end' => isset($dateRange['end']) ? $dateRange['end']->format('Y-m-d') : 'today',
        ], $extra);
    }

    private function _getHistogramInterval(WidgetDataInterface $widgetData): string
    {
        return match ($widgetData->period::getIntervalDimension()) {
            Period::INTERVAL_HOUR => 'hour',
            Period::INTERVAL_MONTH => 'month',
            Period::INTERVAL_YEAR => 'year',
            default => 'day',
        };
    }
}
