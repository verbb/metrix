<?php
namespace verbb\metrix\sources;

use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\widgets\data\PlotData;

use Craft;
use craft\helpers\App;

use yii\base\UserException;

use DateTime;
use Exception;
use Throwable;

use GuzzleHttp\Client;

class Matomo extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'Matomo');
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'matomo';

    public ?string $apiUrl = null;
    public ?string $apiToken = null;
    public ?string $siteId = null;


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['apiUrl', 'apiToken', 'siteId'], 'required', 'when' => fn($model) => $model->enabled];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['apiToken'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#4b77be';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 457.66 258.67"><path fill="currentColor" d="m314.92,195.39l56.17-87.5-.23-.16.23.16c8.05-11.95,12.66-26.33,12.66-41.72,0-2.11-.08-4.14-.23-6.17l62.66,95.47c.23.31.31.55.55.86l1.17,1.8-.08.08c6.17,10.08,9.77,21.88,9.84,34.45,0,36.41-29.53,65.94-65.94,65.94-22.34,0-41.95-11.09-53.91-28.05l-.08.08-.39-.62c-.31-.47-.62-1.02-1.02-1.48m-26.64-41.25l35.94-56.02c-1.95,1.09-3.98,2.19-6.09,3.12-.16.08-.31.16-.39.16-1.95.86-3.91,1.64-5.94,2.34-.39.16-.7.23-1.09.39-.55.16-1.17.39-1.72.55-.78.23-1.64.47-2.5.7-.47.16-.94.23-1.41.39l-1.88.47-1.17.23c-.94.23-1.95.39-2.97.55-.31.08-.7.08-1.02.16-.94.16-1.8.23-2.73.31-.16,0-.39.08-.55.08l-3.28.23c-.31,0-.55,0-.86.08-1.17.08-2.27.08-3.44.08-1.25,0-2.5,0-3.75-.08-.39,0-.86-.08-1.25-.08-.78-.08-1.64-.08-2.42-.16-.47-.08-1.02-.08-1.48-.16-.7-.08-1.48-.16-2.19-.31-.55-.08-1.02-.16-1.56-.23-.7-.08-1.33-.23-2.03-.39-.55-.08-1.09-.23-1.56-.31-.62-.16-1.25-.31-1.95-.47-.55-.16-1.09-.31-1.64-.39-.62-.16-1.25-.31-1.88-.55l-1.64-.47c-.62-.16-1.17-.39-1.72-.62-.55-.16-1.09-.39-1.64-.62-.55-.23-1.09-.47-1.64-.62l-1.64-.7c-.55-.23-1.02-.47-1.56-.7-.55-.23-1.09-.55-1.64-.78-.39-.23-.86-.47-1.25-.62l-.08-.16c-.55-.31-1.09-.55-1.64-.86-.39-.23-.86-.47-1.25-.7-.62-.31-1.17-.7-1.8-1.02-.31-.16-.55-.39-.86-.55-1.64-1.02-3.2-2.11-4.69-3.2-1.64-1.25-3.28-2.58-4.84-3.91-.16-.16-.31-.23-.47-.39-.7-.62-1.33-1.25-1.95-1.87-.16-.16-.31-.31-.55-.47l-1.88-1.87c-.16-.16-.31-.39-.55-.55-.62-.62-1.17-1.33-1.8-1.95-.16-.16-.31-.39-.47-.55-.55-.7-1.17-1.41-1.72-2.11-.16-.16-.31-.31-.39-.55-.55-.7-1.09-1.48-1.64-2.19-.08-.16-.23-.31-.31-.47-.55-.78-1.09-1.56-1.64-2.42-.08-.08-.16-.23-.23-.31l-1.64-2.58-.08-.08c-5.08-8.67-8.44-18.44-9.69-28.83,0-.16,0-.31-.08-.47l-30.39-42.97h-.08C191.8,12.97,171.09.39,147.27.39h-.31c-23.75,0-44.53,12.58-56.09,31.41h-.08L29.69,127.19c10.78-6.02,23.13-9.38,36.25-9.38,38.28,0,69.92,28.83,74.37,65.86l34.3,48.12h.08c11.95,16.25,31.25,26.88,53.05,26.88h.31c21.8,0,41.02-10.55,53.05-26.88h.08l.55-.86c1.33-1.88,2.58-3.83,3.83-5.94l24.14-37.66.08.16-.08-.16v-.08h0Zm-67.11-121.25c0,36.48,29.53,66.02,66.02,66.02s66.02-29.53,66.02-66.02S345.08,0,308.59,0s-66.02,29.53-66.02,66.02ZM0,192.73c0,36.41,29.53,65.94,65.94,65.94s65.94-29.53,65.94-65.94-29.53-65.94-65.94-65.94S0,156.33,0,192.73Z"/></svg>';
    }

    public function getApiUrl(): ?string
    {
        return App::parseEnv($this->apiUrl);
    }

    public function getApiToken(): ?string
    {
        return App::parseEnv($this->apiToken);
    }

    public function getSiteId(): ?string
    {
        return App::parseEnv($this->siteId);
    }

    public function getEndpointAttributes(): array
    {
        return ['apiUrl'];
    }

    public function fetchSourceSettings(string $settingsKey): ?array
    {
        try {
            if ($settingsKey === 'siteId') {
                $options = [];

                $sites = $this->request('POST', '', [
                    'form_params' => [
                        'module' => 'API',
                        'method' => 'SitesManager.getSitesWithAtLeastViewAccess',
                        'format' => 'json',
                        'token_auth' => $this->getApiToken(),
                    ],
                ]);

                foreach ($sites as $site) {
                    $options[] = [
                        'label' => $site['name'],
                        'value' => $site['idsite'],
                    ];
                }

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

    // Matomo's `date` parameter only takes whole dates.
    public function supportsPartialDayRanges(): bool
    {
        return false;
    }

    public function fetchAvailableMetrics(): array
    {
        $metrics = [
            'nb_visits' => 'Total Visits',
            'nb_uniq_visitors' => 'Unique Visitors',
            'nb_pageviews' => 'Pageviews',
            'avg_time_on_site' => 'Average Time on Site',
            'bounce_rate' => 'Bounce Rate',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($metrics), $metrics);
    }

    public function fetchAvailableDimensions(): array
    {
        $dimensions = [
            'browser' => 'Browser',
            'country' => 'Country',
            'city' => 'City',
            'referrer' => 'Referrer',
        ];

        return array_map(fn($key, $label) => [
            'label' => Craft::t('metrix', $label),
            'value' => $key,
        ], array_keys($dimensions), $dimensions);
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        $plot = is_a($widgetData->widget::getDataType(), PlotData::class, true);

        // Charts use Matomo's daily reports, which can't fill hourly buckets, so every hour would
        // read as 0. Say so instead. Thrown outside the `try` so it isn't wrapped as an API error.
        if ($plot && $widgetData->period::getIntervalDimension() === Period::INTERVAL_HOUR) {
            throw new Exception(Craft::t('metrix', 'Hourly charts aren’t available for Matomo. Choose a longer period, or use a Counter widget for this period.'));
        }

        try {
            if ($widgetData->widget::supportsDimensions() && $widgetData->dimension) {
                return $this->_fetchDimensionData($widgetData);
            }

            return $this->_fetchSummaryData($widgetData);
        } catch (UserException $e) {
            // Already a clear message for the dashboard, so don't wrap it as an API error.
            throw $e;
        } catch (Throwable $e) {
            self::apiError($this, $e);
        }

        return [];
    }

    public function fetchConnection(): bool
    {
        try {
            $response = $this->request('POST', '', [
                'form_params' => [
                    'module' => 'API',
                    'method' => 'API.getMatomoVersion',
                    'format' => 'json',
                    'token_auth' => $this->getApiToken(),
                ],
            ]);

            if (isset($response['value']) && is_string($response['value'])) {
                return true;
            }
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

        $apiUrl = $this->getApiUrl();

        // The URL is only required once the source is enabled, and its environment variable can be missing.
        if (!$apiUrl) {
            throw new Exception(Craft::t('metrix', 'Matomo’s API URL is empty. Enter it in the source’s settings, or set the environment variable it uses.'));
        }

        return $this->_client = Craft::createGuzzleClient(array_merge([
            'base_uri' => rtrim($apiUrl, '/') . '/',
            'headers' => ['Authorization' => 'Bearer ' . $this->getApiToken()],
        ], ProviderUrl::requestOptions($apiUrl)));
    }

    public function request(string $method, string $url, array $options = []): mixed
    {
        $response = parent::request($method, $url, $options);

        if (is_array($response) && ($response['result'] ?? null) === 'error') {
            throw new Exception('Matomo could not provide the requested report. Check the site, token and report settings.');
        }

        return $response;
    }


    // Protected Methods
    // =========================================================================

    public function supportsAnalyticsScope(): bool
    {
        return true;
    }

    public function applyAnalyticsScope(array &$request, AnalyticsScope $scope): void
    {
        $parts = [];

        if ($hostname = $scope->getResolvedHostname()) {
            // Matomo has no hostname segment, but it stores page URLs as `host/path` without the
            // protocol or `www.`, so a hostname filter becomes a `pageUrl` filter on the URL's start.
            $host = $this->_storedHost($hostname);

            $parts[] = match ($scope->getHostnameMatch()) {
                AnalyticsScope::MATCH_EXACT => 'pageUrl=^' . $host . '/',
                // Matomo can't search the host alone, so this can also match the text in a path.
                AnalyticsScope::MATCH_CONTAINS => 'pageUrl=@' . $host,
                default => 'pageUrl=^' . $host,
            };
        }

        if ($path = $scope->getResolvedPathPrefix()) {
            // Matomo stores page URLs as `host/path` without the protocol or `www.`, so a bare path can
            // only match with Contains. A Craft site's host comes from its base URL. A manual path
            // prefix has no host to add, so it still only matches with Contains.
            $value = $this->_craftSiteUrlHost($scope) . $path;

            // Craft site paths end at a segment boundary, so `/de` doesn't also match `/design`. The site's
            // own home page can also carry a query string. Matomo gives `,` (OR) precedence over `;` (AND).
            $parts[] = $scope->isPathSegmentMatch()
                ? 'pageUrl==' . $value . ',pageUrl=^' . $value . '/,pageUrl=^' . $value . '?'
                : 'pageUrl' . $this->_matomoOperator($scope->getPathMatch()) . $value;
        }

        if ($parts === []) {
            return;
        }

        $segment = implode(';', $parts);

        if (!empty($request['segment'])) {
            $request['segment'] .= ';' . $segment;
        } else {
            $request['segment'] = $segment;
        }
    }

    protected function getCanonicalMetricMap(): array
    {
        return [
            'visitors' => 'nb_uniq_visitors',
            'pageviews' => 'nb_pageviews',
            'sessions' => 'nb_visits',
            'bounce_rate' => 'bounce_rate',
            'avg_duration' => 'avg_time_on_site',
        ];
    }

    protected function getCanonicalDimensionMap(): array
    {
        return [
            'referrer' => 'referrer',
            'country' => 'country',
            'browser' => 'browser',
            'city' => 'city',
        ];
    }


    // Private Methods
    // =========================================================================

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function _withAnalyticsScope(array $params, WidgetDataInterface $widgetData): array
    {
        $this->applyWidgetAnalyticsScope($params, $widgetData);

        return $params;
    }

    private function _matomoOperator(string $match): string
    {
        return match ($match) {
            AnalyticsScope::MATCH_EXACT => '==',
            AnalyticsScope::MATCH_CONTAINS => '=@',
            default => '=^',
        };
    }

    /**
     * The host a Craft site scope's page URLs are stored under in Matomo (without `www.`), or an
     * empty string for other scopes and for a base URL without a host.
     */
    private function _craftSiteUrlHost(AnalyticsScope $scope): string
    {
        $site = $scope->mode === AnalyticsScope::MODE_CRAFT_SITE ? $scope->getCraftSite() : null;
        $host = $site ? parse_url((string)$site->getBaseUrl(), PHP_URL_HOST) : null;

        return is_string($host) ? $this->_storedHost(strtolower($host)) : '';
    }

    /**
     * A host as Matomo stores it, without `www.`. Browsers send international domains as punycode, so `münchen.example`
     * is stored as `xn--mnchen-3ya.example`.
     */
    private function _storedHost(string $host): string
    {
        $host = preg_replace('/^www\.(?=.)/', '', $host);

        // Leave plain hosts alone, including parts of one for Begins with and Contains.
        if (!preg_match('/[^\x00-\x7F]/', $host)) {
            return $host;
        }

        return idn_to_ascii($host, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46) ?: $host;
    }

    private function _fetchSummaryData(WidgetDataInterface $widgetData): array
    {
        $intervalDimension = is_a($widgetData->widget::getDataType(), PlotData::class, true)
            ? $this->_getIntervalDimension($widgetData)
            : 'range';
        $dateRange = $this->_getDateRange($widgetData);
        $startDate = $dateRange['start']->format('Y-m-d');
        $endDate = $dateRange['end']->format('Y-m-d');

        $params = [
            'module' => 'API',
            'method' => $widgetData->metric === 'nb_pageviews' ? 'Actions.get' : 'VisitsSummary.get',
            'idSite' => $this->getSiteId(),
            'period' => $intervalDimension,
            'date' => "$startDate,$endDate",
            'format' => 'json',
            'format_metrics' => 0,
            'token_auth' => $this->getApiToken(),
        ];

        // By default Matomo processes unique visitors for days, weeks and months, but not for ranges, even when the
        // range is exactly one of those.
        if ($intervalDimension === 'range' && $widgetData->metric === 'nb_uniq_visitors' && $period = $this->_getWholePeriod($startDate, $endDate)) {
            $params['period'] = $period;
            $params['date'] = $startDate;
        }

        $this->applyWidgetAnalyticsScope($params, $widgetData);

        $response = $this->request('POST', '', ['form_params' => $params]);
        $data = [];
        $hasMetrics = false;

        foreach ($response as $key => $result) {
            // Periods with no traffic come back as empty arrays, so only reported metrics count.
            if (!is_array($result) || $result !== []) {
                $hasMetrics = true;
            }

            // Single-day summary may be a flat metric map rather than date => metrics.
            if (is_array($result) && array_key_exists($widgetData->metric, $result)) {
                $date = new DateTime($key);
                $dateKey = $intervalDimension === 'month' ? $date->format('Y-m-01') : $date->format('Y-m-d');
                $data[$dateKey] = $this->_numericValue($result[$widgetData->metric], $widgetData->metric);
            } elseif ($key === $widgetData->metric) {
                $data['total'] = $this->_numericValue($result, $widgetData->metric);
            }
        }

        if ($hasMetrics && $data === []) {
            throw $this->_missingMetricException($widgetData, false);
        }

        // All Time has no range of its own and covers everything Matomo has, so its months are always whole.
        if ($intervalDimension === 'month' && $widgetData->period::getCurrentDateRange()) {
            return $this->_replacePartMonths($data, $params, $startDate, $endDate, $widgetData->metric);
        }

        return $data;
    }

    /**
     * Matomo reports whole months whatever the dates are. Ask again for a first or last month that the range only
     * covers part of, so days outside it aren't counted.
     */
    private function _replacePartMonths(array $data, array $params, string $startDate, string $endDate, ?string $metric): array
    {
        $today = (new DateTime())->format('Y-m-d');
        $partMonths = [];

        foreach ([$startDate, $endDate] as $date) {
            $firstDay = (new DateTime($date))->format('Y-m-01');
            $lastDay = (new DateTime($date))->format('Y-m-t');
            $from = max($startDate, $firstDay);
            $to = min($endDate, $lastDay);

            // The rest of the current month has no visits yet, so it counts as whole.
            if ($from !== $firstDay || ($to !== $lastDay && $to < $today)) {
                $partMonths[$firstDay] = [$from, $to];
            }
        }

        foreach (array_intersect_key($partMonths, $data) as $month => [$from, $to]) {
            $dates = ['period' => 'range', 'date' => "$from,$to"];

            // Matomo has unique visitors if those days are exactly one day or week.
            if ($metric === 'nb_uniq_visitors' && $period = $this->_getWholePeriod($from, $to)) {
                $dates = ['period' => $period, 'date' => $from];
            }

            $response = $this->request('POST', '', ['form_params' => array_merge($params, $dates)]);

            // Matomo has no unique visitors for a range by default. No value is better than the whole month's.
            $data[$month] = match (true) {
                empty($response) => 0,
                isset($response[$metric]) => $this->_numericValue($response[$metric], $metric),
                default => null,
            };
        }

        return $data;
    }

    private function _numericValue(mixed $value, ?string $metric): float|int
    {
        if (is_string($value) && str_ends_with($value, '%')) {
            return (float)$value;
        }

        if ($metric === 'bounce_rate' && is_numeric($value)) {
            return round((float)$value * 100, 2);
        }

        return is_numeric($value) ? $value + 0 : 0;
    }

    /**
     * Matomo has no report by referrer name, and `Referrers.getAll` lists search traffic by keyword instead
     * of search engine. So ask which referrer types had visits, then merge those types' reports, which name
     * each referrer. Like `getAll`, only types with visits are requested. That keeps `getSocials` and
     * `getAIAssistants` from rebuilding an empty report from website rows that `getWebsites` already lists,
     * and Matomo before 5.5 never has an AI assistant type, so it's never asked for that report.
     */
    private function _fetchReferrerRows(array $params, ?string $metric, int $limit): array
    {
        $typeParams = $params;
        unset($typeParams['filter_limit'], $typeParams['filter_sort_column'], $typeParams['filter_sort_order']);

        $response = $this->request('POST', '', ['form_params' => $typeParams]);
        $types = [];

        foreach (is_array($response) ? $response : [] as $row) {
            // Each type row carries a segment such as `referrerType==search`, on every Matomo since 3.0.
            if (is_array($row) && is_string($row['segment'] ?? null) && preg_match('/(?:^|;)referrerType==(\w+)(?:;|$)/', $row['segment'], $match)) {
                $types[] = $match[1];
            }
        }

        $reports = [
            'search' => 'Referrers.getSearchEngines',
            'website' => 'Referrers.getWebsites',
            'social' => 'Referrers.getSocials',
            'campaign' => 'Referrers.getCampaigns',
            'ai' => 'Referrers.getAIAssistants',
        ];

        $rows = [];

        foreach ($reports as $type => $method) {
            if (!in_array($type, $types, true)) {
                continue;
            }

            $response = $this->request('POST', '', ['form_params' => array_merge($params, ['method' => $method])]);

            foreach (is_array($response) ? $response : [] as $row) {
                $label = is_array($row) ? (string)($row['label'] ?? '') : '';

                if ($label === '') {
                    continue;
                }

                if (!isset($rows[$label])) {
                    $rows[$label] = $row;

                    continue;
                }

                // The same name from two reports, such as a campaign named after a website.
                $rows[$label] = $this->_mergeRows($rows[$label], $row);
            }
        }

        // Each report is already sorted by the metric and cut to the row limit, so the merged top rows are complete.
        uasort($rows, fn($a, $b) => $this->_numericValue($b[$metric] ?? null, $metric) <=> $this->_numericValue($a[$metric] ?? null, $metric));

        return array_slice(array_values($rows), 0, $limit);
    }

    /**
     * Combines two rows with the same name by adding the counts and weighting the rates by visits.
     */
    private function _mergeRows(array $existing, array $row): array
    {
        $merged = $existing;
        $existingVisits = $this->_numericValue($existing['nb_visits'] ?? null, 'nb_visits');
        $rowVisits = $this->_numericValue($row['nb_visits'] ?? null, 'nb_visits');

        foreach (['avg_time_on_site', 'bounce_rate'] as $rate) {
            if ($existingVisits + $rowVisits > 0 && is_numeric($existing[$rate] ?? null) && is_numeric($row[$rate] ?? null)) {
                $merged[$rate] = ($existing[$rate] * $existingVisits + $row[$rate] * $rowVisits) / ($existingVisits + $rowVisits);
            }
        }

        foreach (['nb_visits', 'nb_uniq_visitors', 'nb_pageviews'] as $count) {
            if (is_numeric($row[$count] ?? null)) {
                $merged[$count] = $this->_numericValue($existing[$count] ?? null, $count) + $row[$count];
            }
        }

        return $merged;
    }

    private function _fetchDimensionData(WidgetDataInterface $widgetData): array
    {
        $method = match ($widgetData->dimension) {
            'browser' => 'DevicesDetection.getBrowsers',
            'country' => 'UserCountry.getCountry',
            'city' => 'UserCountry.getCity',
            // Merged from the per-type reports in `_fetchReferrerRows()`.
            'referrer' => 'Referrers.getReferrerType',
            default => null,
        };

        if (!$method) {
            return [];
        }

        $dateRange = $this->_getDateRange($widgetData);
        $startDate = $dateRange['start']->format('Y-m-d');
        $endDate = $dateRange['end']->format('Y-m-d');
        $metric = $widgetData->metric;
        $limit = $widgetData->getRowLimit();

        $params = $this->_withAnalyticsScope([
            'module' => 'API',
            'method' => $method,
            'idSite' => $this->getSiteId(),
            'period' => 'range',
            'date' => "$startDate,$endDate",
            'format' => 'json',
            'format_metrics' => 0,
            'filter_limit' => $limit,
            'filter_sort_column' => $metric,
            'filter_sort_order' => 'desc',
            'token_auth' => $this->getApiToken(),
        ], $widgetData);

        $response = $widgetData->dimension === 'referrer'
            ? $this->_fetchReferrerRows($params, $metric, $limit)
            : $this->request('POST', '', ['form_params' => $params]);

        if (!is_array($response)) {
            return [];
        }

        $data = [];
        $rows = [];
        $hasMetric = false;

        foreach ($response as $row) {
            if (!is_array($row)) {
                continue;
            }

            $label = $row['label'] ?? null;

            if ($label === null || $label === '') {
                continue;
            }

            // Matomo groups cities by region code, so a region whose code changed lists the same city twice.
            if (isset($rows[$label])) {
                $row = $this->_mergeRows($rows[$label], $row);
            }

            $rows[$label] = $row;
            $value = $row[$metric] ?? null;
            $hasMetric = $hasMetric || array_key_exists($metric, $row);

            $data[(string)$label] = $this->_numericValue($value, $metric);
        }

        // Rows without the requested column would otherwise all read as 0.
        if ($data !== [] && !$hasMetric) {
            throw $this->_missingMetricException($widgetData, true);
        }

        return $data;
    }

    /**
     * Matomo leaves out columns it hasn't processed or doesn't have for a report. Reporting that
     * as 0 would look like real data, so explain it instead. Unique Visitors is the common case,
     * with different limits per report (Matomo FAQ 113). Visits Overview only has them for days,
     * weeks and months by default (days and weeks on Matomo Cloud), unless date ranges are
     * enabled. Breakdowns such as Countries only have them in Day reports, whatever the config.
     */
    private function _missingMetricException(WidgetDataInterface $widgetData, bool $dimensionReport): UserException
    {
        if ($widgetData->metric === 'nb_uniq_visitors') {
            if ($dimensionReport) {
                $dimensions = array_column($this->fetchAvailableDimensions(), 'label', 'value');

                return new UserException(Craft::t('metrix', 'Matomo only reports Unique Visitors by {dimension} for single days, so they can’t be shown for this date range. Use Total Visits instead.', [
                    'dimension' => $dimensions[$widgetData->dimension] ?? $widgetData->dimension,
                ]));
            }

            return new UserException(Craft::t('metrix', 'Matomo didn’t return Unique Visitors for this date range. Matomo only processes Unique Visitors for some periods, such as days and weeks, unless it’s configured otherwise.'));
        }

        $metrics = array_column($this->fetchAvailableMetrics(), 'label', 'value');

        return new UserException(Craft::t('metrix', 'Matomo didn’t return “{metric}” for this report.', [
            'metric' => $metrics[$widgetData->metric] ?? $widgetData->metric,
        ]));
    }

    private function _getDateRange(WidgetDataInterface $widgetData): array
    {
        $range = $widgetData->period::getCurrentDateRange();

        if ($range) {
            return $range;
        }

        $site = $this->request('POST', '', ['form_params' => [
            'module' => 'API',
            'method' => 'SitesManager.getSiteFromId',
            'idSite' => $this->getSiteId(),
            'format' => 'json',
            'token_auth' => $this->getApiToken(),
        ]]);
        $created = $site['ts_created'] ?? $site[0]['ts_created'] ?? null;

        if (!$created) {
            throw new Exception(Craft::t('metrix', 'Unable to determine the Matomo site’s reporting start date.'));
        }

        return ['start' => new DateTime($created), 'end' => new DateTime()];
    }

    /**
     * The Matomo period that covers exactly these dates, if there is one. Matomo's weeks start on Monday.
     */
    private function _getWholePeriod(string $startDate, string $endDate): ?string
    {
        $start = new DateTime($startDate);

        return match (true) {
            $startDate === $endDate => 'day',
            $start->format('N') === '1' && (clone $start)->modify('+6 days')->format('Y-m-d') === $endDate => 'week',
            $start->format('j') === '1' && $start->format('Y-m-t') === $endDate => 'month',
            default => null,
        };
    }

    private function _getIntervalDimension(WidgetDataInterface $widgetData): string
    {
        $intervalDimension = $widgetData->period::getIntervalDimension();

        // Matomo doesn't support hourly intervals by default; this requires custom plugins
        if ($intervalDimension === Period::INTERVAL_HOUR) {
            return 'day';
        }

        if ($intervalDimension === Period::INTERVAL_DAY) {
            return 'day';
        }

        if ($intervalDimension === Period::INTERVAL_MONTH) {
            return 'month';
        }

        return 'day';
    }
}
