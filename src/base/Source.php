<?php
namespace verbb\metrix\base;

use verbb\metrix\Metrix;
use verbb\metrix\helpers\Canonical;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\records\Source as SourceRecord;

use Craft;
use craft\base\SavableComponent;
use craft\helpers\App;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use craft\validators\HandleValidator;
use craft\validators\UniqueValidator;

use DateTime;
use Exception;
use Throwable;

use GuzzleHttp\Exception\RequestException;
use verbb\auth\Auth;
use verbb\auth\exceptions\OAuthTokenRefreshException;
use verbb\auth\helpers\Provider as ProviderHelper;
use verbb\metrix\helpers\SourceSecurity;

abstract class Source extends SavableComponent implements SourceInterface
{
    // Static Methods
    // =========================================================================

    public static function supportsOAuthConnection(): bool
    {
        return false;
    }

    public static function supportsConnection(): bool
    {
        return false;
    }

    public static function apiError($source, $exception, $throwError = true): void
    {
        // Permanent OAuth failure — flip Connected off and surface a reconnect message.
        if (self::isOAuthReconnectFailure($exception)) {
            self::_disconnectOAuthAfterAuthFailure($source);

            $messageText = self::reconnectExceptionMessage();
            $message = Craft::t('metrix', 'API error: “{message}” {file}:{line}', [
                'message' => $messageText,
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            Metrix::error($source->name . ': ' . $message);
            Metrix::error($exception->getTraceAsString());

            if ($throwError) {
                throw new Exception($messageText, (int)$exception->getCode(), $exception);
            }

            return;
        }

        $messageText = self::formatExceptionMessage($exception);

        $message = Craft::t('metrix', 'API error: “{message}” {file}:{line}', [
            'message' => $messageText,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);

        Metrix::error($source->name . ': ' . $message);
        Metrix::error($exception->getTraceAsString());

        if ($throwError) {
            throw new Exception($message, (int)$exception->getCode(), $exception);
        }
    }

    /**
     * Short user-facing message for dashboard JSON errors (reconnect vs raw API dump).
     */
    public static function formatDashboardExceptionMessage(Throwable $exception): string
    {
        if (self::isOAuthReconnectFailure($exception)) {
            return self::reconnectExceptionMessage();
        }

        return self::formatExceptionMessage($exception);
    }

    public static function reconnectExceptionMessage(): string
    {
        return Craft::t('metrix', 'This source needs to be reconnected. Open Sources, edit the source, and connect again.');
    }

    /**
     * Whether the exception means the OAuth refresh/access token is permanently unusable.
     */
    public static function isOAuthReconnectFailure(Throwable $exception): bool
    {
        return class_exists(OAuthTokenRefreshException::class)
            && self::_findException($exception, OAuthTokenRefreshException::class) !== null;
    }

    /**
     * Prefer the full HTTP response body over Guzzle's truncated getMessage() summary.
     * Redact secret-looking query parameters from request URIs before returning to the CP.
     */
    public static function formatExceptionMessage(Throwable $exception): string
    {
        $requestException = self::_findRequestException($exception);

        if ($requestException && ($response = $requestException->getResponse())) {
            $body = $response->getBody();

            if ($body->isSeekable()) {
                $body->rewind();
            }

            $responseBody = trim((string)$body);

            if ($responseBody !== '') {
                $decoded = Json::decodeIfJson($responseBody);
                $prettyBody = is_array($decoded)
                    ? Json::encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                    : $responseBody;

                $request = $requestException->getRequest();
                $status = $response->getStatusCode() . ' ' . $response->getReasonPhrase();

                return sprintf(
                    "%s %s resulted in %s:\n%s",
                    $request->getMethod(),
                    self::redactUri((string)$request->getUri()),
                    $status,
                    $prettyBody
                );
            }
        }

        return self::redactUri($exception->getMessage());
    }

    /**
     * Strip credential-like query values from URIs / error strings shown in the CP.
     */
    public static function redactUri(string $value): string
    {
        $value = (string)preg_replace('~(https?://)[^/\s@]+@~i', '$1***@', $value);

        // Query keys commonly carrying tokens/secrets in analytics provider URLs.
        $secretKeys = 'access_token|api_key|apikey|token|secret|password|key|auth|authorization|client_secret|refresh_token';

        return (string)preg_replace_callback(
            '/([?&](?:' . $secretKeys . ')=)([^&]*)/i',
            static fn(array $m) => $m[1] . '***',
            $value,
        );
    }

    private static function _findRequestException(Throwable $exception): ?RequestException
    {
        return self::_findException($exception, RequestException::class);
    }

    /** Walk the exception chain to find the first instance of the requested class. */
    private static function _findException(Throwable $exception, string $class): ?Throwable
    {
        $current = $exception;

        while ($current) {
            if ($current instanceof $class) {
                return $current;
            }

            $current = $current->getPrevious();
        }

        return null;
    }

    /**
     * Drop a dead OAuth token when Auth did not already, such as when a custom source finds out itself. Keep one that
     * was connected after the request that failed.
     */
    private static function _disconnectOAuthAfterAuthFailure($source): void
    {
        if (!$source instanceof OAuthSource || !$source->id) {
            return;
        }

        $token = $source->getToken();

        if ($token && !$source->isTokenFromNewConnection($token)) {
            Auth::getInstance()->getTokens()->deleteTokenByOwnerReference('metrix', (string)$source->id);
        }

        Metrix::$plugin->getSources()->invalidateWidgetDataCache($source);
    }


    // Properties
    // =========================================================================

    public ?string $name = null;
    public ?string $handle = null;
    public ?bool $enabled = null;
    public ?int $sortOrder = null;
    public array $cache = [];
    public ?string $uid = null;

    // Set via config files
    public array $authorizationOptions = [];
    public array $scopes = [];

    private array $_recentPropertyMetadata = [];


    // Public Methods
    // =========================================================================

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['name', 'handle'], 'trim'];
        $rules[] = [['name', 'handle'], 'required'];
        $rules[] = [['name', 'handle'], 'string', 'max' => 255];
        $rules[] = [['name', 'handle'], UniqueValidator::class, 'targetClass' => SourceRecord::class];
        $rules[] = [['id'], 'number', 'integerOnly' => true];

        $rules[] = [
            ['handle'],
            HandleValidator::class,
            'reservedWords' => [
                'dateCreated',
                'dateUpdated',
                'edit',
                'id',
                'new',
                'title',
                'uid',
            ],
        ];

        return $rules;
    }

    public function getProviderName(): string
    {
        return static::displayName();
    }

    public function getProviderHandle(): string
    {
        return static::$providerHandle;
    }

    public function getPrimaryColor(): ?string
    {
        return ProviderHelper::getPrimaryColor(static::$providerHandle);
    }

    public function getIcon(): ?string
    {
        return ProviderHelper::getIcon(static::$providerHandle);
    }

    public function getCpEditUrl(): ?string
    {
        return UrlHelper::cpUrl('metrix/sources/' . $this->handle);
    }

    /**
     * The handle this source is stored under. After a refused save, the edit page holds the posted handle, which can
     * belong to another source, so anything on the page that looks a source up by its handle has to use this one.
     */
    public function getSavedHandle(): ?string
    {
        $savedSource = $this->id ? Metrix::$plugin->getSources()->getSourceById($this->id) : null;

        return $savedSource->handle ?? $this->handle;
    }

    public function isConnected(): bool
    {
        return false;
    }

    public function getSettingsHtml(): ?string
    {
        $handle = StringHelper::toKebabCase(static::$providerHandle);

        return Craft::$app->getView()->renderTemplate(
            'metrix/sources/_types/' . $handle . '/settings',
            array_merge(SourceSecurity::settingsTemplateVariables($this), [
                'fieldVariables' => [
                    'plugin' => 'metrix',
                    'name' => $this::displayName(),
                ],
            ]),
        );
    }

    public function getSourceSettings(string $settingsKey, bool $useCache = true): ?array
    {
        if ($useCache) {
            // Return even if empty, we don't want to force setting the value unless told to
            return $this->getSettingCache($settingsKey);
        }

        $settings = $this->fetchSourceSettings($settingsKey);

        if ($settings !== null) {
            $this->setSettingCache([$settingsKey => $settings]);
        }

        return $settings;
    }

    public function fetchSourceSettings(string $settingsKey): ?array
    {
        return [];
    }

    public function fields(): array
    {
        $fields = parent::fields();

        // Internal state, which can hold provider tokens.
        unset($fields['cache']);

        return $fields;
    }

    public function getCacheKey(): string
    {
        // Use a key that Craft doesn't accept for its own signed request params.
        return $this->_settingsFingerprint(hash('sha256', "metrix-source\0" . Craft::$app->getConfig()->getGeneral()->securityKey));
    }

    public function getCapabilities(): array
    {
        return [
            'realtime' => $this->supportsRealtime(),
            'dimensions' => $this->supportsDimensions(),
            'connection' => static::supportsConnection(),
            'oauth' => static::supportsOAuthConnection(),
            'analyticsScope' => $this->supportsAnalyticsScope(),
        ];
    }

    public function supportsRealtime(): bool
    {
        return method_exists($this, 'fetchRealtimeData');
    }

    /**
     * Whether this source can answer dimension-breakdown widgets (table/pie).
     * Override to false for event-only providers (e.g. Mixpanel).
     */
    public function supportsDimensions(): bool
    {
        return true;
    }

    /**
     * Whether the provider honours the time of day in a date range, so a range that ends part way through a day only
     * counts up to that time. Providers that only take whole dates return false, and Today counters then show no
     * change instead of comparing today so far with the whole of yesterday.
     */
    public function supportsPartialDayRanges(): bool
    {
        return true;
    }

    /**
     * Whether View analytics scope (path/hostname) can be applied to this provider.
     */
    public function supportsAnalyticsScope(): bool
    {
        return false;
    }

    /**
     * Whether the provider refused a request because it no longer keeps data that old.
     */
    public function isRetentionFailure(Throwable $exception): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    public function applyAnalyticsScope(array &$request, AnalyticsScope $scope): void
    {
        // No-op by default — providers opt in via supportsAnalyticsScope() + override.
    }

    /**
     * Whether the provider's metrics and dimensions can be listed without sending it a request. Sources that load their
     * list from the provider override this, so widgets on a source that's turned off don't ask for it.
     */
    public function hasLocalPropertyList(): bool
    {
        return true;
    }

    public function resolveCanonicalMetric(string $key): ?string
    {
        return $this->getCanonicalMetricMap()[$key] ?? null;
    }

    public function resolveCanonicalDimension(string $key): ?string
    {
        return $this->getCanonicalDimensionMap()[$key] ?? null;
    }

    /**
     * Returns the current value for a metric this provider used to offer under another value, so widgets saved with
     * the old value still find their label.
     */
    public function resolveLegacyMetric(string $value): string
    {
        return $value;
    }

    /**
     * Returns the label for a saved metric that isn't in the provider's list. Most values are internal keys, so they
     * have none.
     */
    public function getUnlistedMetricLabel(string $value): ?string
    {
        return null;
    }

    /**
     * Returns the current value for a dimension this provider used to offer under another value, so widgets saved with
     * the old value still find their label.
     */
    public function resolveLegacyDimension(string $value): string
    {
        return $value;
    }

    public function getAvailableMetrics(): array
    {
        return Canonical::mergeGroupedPropertyOptions(
            $this,
            $this->fetchAvailableMetrics(),
            'metrics',
        );
    }

    public function getAvailableDimensions(): array
    {
        return Canonical::mergeGroupedPropertyOptions(
            $this,
            $this->fetchAvailableDimensions(),
            'dimensions',
        );
    }

    public function fetchAvailableMetrics(): array
    {
        return [];
    }

    public function fetchAvailableDimensions(): array
    {
        return [];
    }


    // Protected Methods
    // =========================================================================

    /** Apply the widget’s View scope to a request when active and supported. */
    protected function applyWidgetAnalyticsScope(array &$request, WidgetDataInterface $widgetData): void
    {
        $scope = $widgetData->scope ?? null;

        if (!$scope instanceof AnalyticsScope || !$scope->isActive() || !$this->supportsAnalyticsScope()) {
            return;
        }

        $this->applyAnalyticsScope($request, $scope);
    }

    protected function setSettingCache(array $values): void
    {
        $this->_ensureSettingCache();
        $this->cache = array_merge($this->cache, $values);

        $data = Json::encode($this->cache);

        // Direct DB update to keep it out of PC, plus speed
        Db::update('{{%metrix_sources}}', ['cache' => $data], ['id' => $this->id]);
    }

    protected function getSettingCache(string $key): mixed
    {
        $this->_ensureSettingCache();

        return $this->cache[$key] ?? null;
    }

    /** Map curated canonical metric keys to this provider's native API values. */
    protected function getCanonicalMetricMap(): array
    {
        return [];
    }

    /** Map curated canonical dimension keys to this provider's native API values. */
    protected function getCanonicalDimensionMap(): array
    {
        return [];
    }

    /**
     * Returns the provider's list of metrics and dimensions, from the cache when it can be. An empty list is only cached
     * for a minute, because it can be from a new account that's about to have some.
     */
    protected function getCachedPropertyMetadata(string $cacheKey, callable $callback): array
    {
        $cache = Metrix::$plugin->getSettings()->enableCache ? Craft::$app->getCache() : null;

        if ($metadata = $cache?->get($cacheKey)) {
            return $metadata;
        }

        // An empty list has its own key, because earlier versions kept one under the main key for a day.
        if ($cache?->get($cacheKey . '.empty')) {
            return [];
        }

        // Every widget label lookup asks for the list, so with caching off, keep it briefly on this instance.
        $recent = $cache ? null : ($this->_recentPropertyMetadata[$cacheKey] ?? null);

        if ($recent && time() - $recent['time'] < 60) {
            return $recent['metadata'];
        }

        $metadata = $callback();

        // A lookup that failed isn't an empty list, so don't keep it.
        if ($metadata === null) {
            return [];
        }

        if (!$cache) {
            $this->_recentPropertyMetadata[$cacheKey] = ['metadata' => $metadata, 'time' => time()];
        } elseif ($metadata) {
            // Cache for 24 hours
            $cache->set($cacheKey, $metadata, 24 * 3600);
        } else {
            $cache->set($cacheKey . '.empty', true, 60);
        }

        return $metadata;
    }


    // Private Methods
    // =========================================================================

    private function _ensureSettingCache(): void
    {
        // Configuration and environment values can change without saving the source.
        $settingsKey = $this->getCacheKey();

        $cachedKey = $this->cache['_settingsKey'] ?? null;

        if ($cachedKey === $settingsKey) {
            return;
        }

        // Sources cached in 2.4.0 and earlier used Craft's own key. Keep their connection status and tokens.
        if ($cachedKey === $this->_settingsFingerprint((string)Craft::$app->getConfig()->getGeneral()->securityKey)) {
            $this->cache['_settingsKey'] = $settingsKey;

            return;
        }

        $this->cache = ['_settingsKey' => $settingsKey];
    }

    private function _settingsFingerprint(string $key): string
    {
        $settings = $this->getSettings();
        array_walk_recursive($settings, static function(&$value) {
            if (is_string($value)) {
                $value = App::parseEnv($value);
            }
        });

        return hash_hmac('sha256', Json::encode([static::class, $settings]), $key);
    }
}
