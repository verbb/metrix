<?php
namespace verbb\metrix\sources;

use verbb\metrix\Metrix;
use verbb\metrix\base\CredentialsSource;
use verbb\metrix\base\Period;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\helpers\Canonical;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use DateTime;
use Throwable;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class MixPanel extends CredentialsSource
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('metrix', 'MixPanel');
    }


    // Properties
    // =========================================================================

    public static string $providerHandle = 'mixPanel';

    public ?string $username = null;
    public ?string $password = null;
    public ?string $projectId = null;

    private array $_metadataFailures = [];


    // Public Methods
    // =========================================================================

    public function supportsDimensions(): bool
    {
        // Mixpanel is event-centric; Metrix dimension widgets are not supported.
        return false;
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['username', 'password', 'projectId'], 'required', 'when' => fn($model) => $model->enabled];

        return $rules;
    }

    public function getCredentialAttributes(): array
    {
        return ['username', 'password'];
    }

    public function getPrimaryColor(): ?string
    {
        return '#1b0b3b';
    }

    public function getIcon(): ?string
    {
        return '<svg viewBox="0 0 106.51 101.62"><path fill="currentColor" d="m30.92,41.92h13.55c-3.38-2.12-4.65-5.08-6.35-10.58l-5.08-18.84C30.71,4.02,28.8,0,19.48,0H.02v5.08h2.76c5.71,0,6.35,2.12,8.05,8.47l4.44,16.52c2.32,8.05,5.93,11.85,15.67,11.85h-.02Zm31.33,0h13.55c9.73,0,13.12-3.82,15.46-11.85l4.44-16.52c1.7-6.35,2.53-8.47,8.05-8.47h2.76V0h-19.26c-9.53,0-11.43,3.82-13.55,12.49l-5.08,18.84c-1.7,5.71-2.98,8.47-6.37,10.58Zm-17.78,17.78h17.78v-17.78h-17.78v17.78ZM.02,101.62h19.47c9.32,0,11.23-4.02,13.55-12.49l5.08-18.84c1.7-5.5,2.97-8.47,6.35-10.58h-13.55c-9.73,0-13.34,3.82-15.67,11.85l-4.44,16.52c-1.7,6.35-2.33,8.47-8.05,8.47H0v5.08h.02Zm87.2,0h19.26v-5.08h-2.76c-5.5,0-6.35-2.12-8.05-8.47l-4.44-16.52c-2.33-8.05-5.71-11.85-15.46-11.85h-13.52c3.38,2.12,4.62,4.88,6.32,10.58l5.08,18.84c2.12,8.68,4.02,12.49,13.55,12.49h.02Z"/></svg>';
    }

    public function getUsername(): ?string
    {
        return App::parseEnv($this->username);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getProjectId(): ?string
    {
        return App::parseEnv($this->projectId);
    }

    public function hasLocalPropertyList(): bool
    {
        // Nothing is meant to be read from the cache while it's off.
        return Metrix::$plugin->getSettings()->enableCache
            && Craft::$app->getCache()->get('metrix.mixPanel.metadata.' . $this->getProjectId());
    }

    public function fetchAvailableMetrics(): array
    {
        $data = $this->_getPropertyMetadata();

        return array_map(fn($metric) => [
            'label' => $metric,
            'value' => $metric
        ], $data ?? []);
    }

    // Mixpanel only lists events from the last 31 days, but an older event still has data and its value is its name.
    public function getUnlistedMetricLabel(string $value): ?string
    {
        return Canonical::isCanonicalValue($value) ? null : $value;
    }

    public function fetchData(WidgetDataInterface $widgetData): array
    {
        $intervalDimension = $this->_getIntervalDimension($widgetData);
        $dateRange = $widgetData->period::getCurrentDateRange();

        if (!$dateRange) {
            $dateRange = ['start' => new DateTime('1970-01-01'), 'end' => new DateTime()];
        }

        $startDate = $dateRange['start']->format('Y-m-d');
        $endDate = $dateRange['end']->format('Y-m-d');

        $params = [
            'project_id' => $this->getProjectId(),
            'from_date' => $startDate,
            'to_date' => $endDate,
            'event' => Json::encode([$widgetData->metric]),
            'type' => 'general',
            'unit' => $intervalDimension,
        ];

        $response = $this->request('GET', 'events', ['query' => $params]);

        $data = $response['data'] ?? [];
        $series = $data['series'] ?? [];
        $values = $data['values'][$widgetData->metric] ?? [];

        $formattedData = [];

        // `to_date` covers the whole day, so for a range that ended on an earlier day, such as Today's comparison up to
        // the same time yesterday, drop the hours after its end. Hours are labelled in the project's time zone, so the
        // current day is left alone to keep its total matching Mixpanel's own. An end of exactly midnight is a plain date
        // from a custom period, so it still means the whole day.
        $trimHours = $intervalDimension === 'hour' && $dateRange['end']->format('H:i:s') !== '00:00:00' && $endDate < (new DateTime())->format('Y-m-d');

        foreach ($series as $dimension) {
            if ($trimHours && strtotime($dimension) > $dateRange['end']->getTimestamp()) {
                continue;
            }

            $formattedData[$dimension] = (int)($values[$dimension] ?? 0);
        }

        return $formattedData;
    }

    public function fetchConnection(): bool
    {
        try {
            $this->request('GET', 'events/names', [
                'query' => [
                    'project_id' => $this->getProjectId(),
                    'type' => 'general',
                    'limit' => 1,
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

        return $this->_client = Craft::createGuzzleClient([
            'base_uri' => 'https://mixpanel.com/api/query/',
            'auth' => [$this->getUsername(), $this->getPassword()],
        ]);
    }


    // Protected Methods
    // =========================================================================

    protected function getCanonicalMetricMap(): array
    {
        // Mixpanel metrics are event names; canonical keys resolve when an event name matches.
        return [];
    }


    // Private Methods
    // =========================================================================

    private function _getPropertyMetadata(): array
    {
        $cacheKey = 'metrix.mixPanel.metadata.' . $this->getProjectId();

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
                    $query = ['project_id' => $this->getProjectId(), 'type' => 'general'];

                    try {
                        // Mixpanel only returns 255 names by default. It has a soft limit of 5,000 per project.
                        return $this->request('GET', 'events/names', ['query' => $query + ['limit' => 5000]]);
                    } catch (ClientException $e) {
                        if ($e->getResponse()->getStatusCode() !== 400) {
                            throw $e;
                        }

                        // Mixpanel doesn't document a highest limit, so use its default if it refuses this one.
                        return $this->request('GET', 'events/names', ['query' => $query]);
                    }
                } catch (Throwable $e) {
                    self::apiError($this, $e);

                    return null; // In case of error, don't cache anything
                }
            });
        } catch (Throwable $e) {
            $this->_metadataFailures[$cacheKey] = ['exception' => $e, 'time' => time()];

            throw $e;
        }
    }

    private function _getIntervalDimension(WidgetDataInterface $widgetData): string
    {
        $intervalDimension = $widgetData->period::getIntervalDimension();

        if ($intervalDimension === Period::INTERVAL_HOUR) {
            return 'hour';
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
