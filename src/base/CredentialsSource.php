<?php
namespace verbb\metrix\base;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

use Exception;
use Throwable;

abstract class CredentialsSource extends Source implements CredentialSourceInterface
{
    // Static Methods
    // =========================================================================

    public static function supportsConnection(): bool
    {
        return true;
    }


    // Constants
    // =========================================================================

    public const CONNECT_SUCCESS = 'success';


    // Properties
    // =========================================================================

    protected ?Client $_client = null;


    // Abstract Methods
    // =========================================================================

    abstract public function getClient(): Client;


    // Public Methods
    // =========================================================================

    public function fetchConnection(): bool
    {
        return true;
    }

    /**
     * Fail closed for custom providers until they classify ordinary settings separately.
     */
    public function getCredentialAttributes(): array
    {
        return $this->settingsAttributes();
    }

    /**
     * Settings which determine where credentials are sent.
     */
    public function getEndpointAttributes(): array
    {
        return [];
    }

    public function isConfigured(): bool
    {
        // Validate resolved settings without replacing stored environment references or form errors.
        $source = clone $this;
        $source->enabled = true;
        $attributes = $source->settingsAttributes();

        foreach ($attributes as $attribute) {
            if (is_string($source->$attribute)) {
                $source->$attribute = App::parseEnv($source->$attribute) ?? '';
            }
        }

        return $source->validate($attributes);
    }

    public function isConnected(): bool
    {
        return $this->getSettingCache('connection') === self::CONNECT_SUCCESS;
    }

    public function checkConnection(bool $useCache = true): bool
    {
        if ($useCache && $status = $this->getSettingCache('connection')) {
            if ($status === self::CONNECT_SUCCESS) {
                return true;
            }
        }

        $success = false;

        try {
            $success = $this->fetchConnection();

            return $success;
        } finally {
            $this->setSettingCache(['connection' => $success ? self::CONNECT_SUCCESS : null]);
        }
    }

    public function request(string $method, string $url, array $options = []): mixed
    {
        try {
            $client = $this->getClient();
            // Provider redirects must never move credentials away from the
            // origin which was validated and pinned when the client was built.
            $options[RequestOptions::ALLOW_REDIRECTS] = false;
            // A proxy would resolve HTTPS CONNECT targets itself, bypassing
            // the local DNS validation and CURLOPT_RESOLVE pinning.
            $options[RequestOptions::PROXY] = null;
            $response = $client->request($method, $url, $options);

            // Guzzle only throws from 400 up. A redirect can have no body, which would otherwise pass for a working
            // connection with no traffic.
            if ($response->getStatusCode() >= 300 && $response->getStatusCode() < 400) {
                throw new Exception($this->_redirectMessage($response));
            }

            return Json::decode($response->getBody()->getContents(), true);
        } catch (Throwable $e) {
            throw $e;
        }
    }


    // Private Methods
    // =========================================================================

    private function _redirectMessage(ResponseInterface $response): string
    {
        // The address is enough to fix the source's URL. The query could repeat a credential from the request.
        $location = self::redactUri((string)preg_replace('/[?#].*$/s', '', $response->getHeaderLine('Location')));

        $message = $location === ''
            ? Craft::t('metrix', 'The provider redirected this request, and Metrix doesn’t follow redirects.')
            : Craft::t('metrix', 'The provider redirected this request to {url}, and Metrix doesn’t follow redirects.', ['url' => $location]);

        // Most providers have a fixed address, so there's no URL to check in their settings.
        return $this->getEndpointAttributes()
            ? $message . ' ' . Craft::t('metrix', 'Check the URL in the source’s settings.')
            : $message;
    }
}
