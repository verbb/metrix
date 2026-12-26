<?php
namespace verbb\metrix\base;

use Craft;
use craft\helpers\UrlHelper;

use verbb\auth\Auth;
use verbb\auth\base\OAuthProviderInterface;
use verbb\auth\base\OAuthProviderTrait;
use verbb\auth\exceptions\OAuthTokenRefreshException;
use verbb\auth\models\Token;

abstract class OAuthSource extends Source implements CredentialSourceInterface, OAuthProviderInterface
{
    // Static Methods
    // =========================================================================

    public static function supportsOAuthConnection(): bool
    {
        return true;
    }

    public static function supportsConnection(): bool
    {
        return true;
    }


    // Traits
    // =========================================================================

    use OAuthProviderTrait {
        request as private _sendOAuthRequest;
    }


    // Properties
    // =========================================================================

    // The ID of the stored token the last request used, `null` if there wasn't one, or `false` before any request.
    private int|false|null $_requestTokenId = false;


    // Abstract Methods
    // =========================================================================

    abstract public static function getOAuthProviderClass(): string;


    // Public Methods
    // =========================================================================

    public function settingsAttributes(): array
    {
        // These won't be picked up in a Trait
        $attributes = parent::settingsAttributes();
        $attributes[] = 'clientId';
        $attributes[] = 'clientSecret';

        return $attributes;
    }

    public function getCredentialAttributes(): array
    {
        return ['clientId', 'clientSecret'];
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [
            ['clientId', 'clientSecret'], 'required', 'when' => function($model) {
                return $model->enabled;
            },
        ];

        return $rules;
    }

    public function isConfigured(): bool
    {
        return (bool)($this->getClientId() && $this->getClientSecret());
    }

    public function isConnected(): bool
    {
        return (bool)$this->getToken();
    }

    public function getRedirectUri(): ?string
    {
        // Check for Headless Mode and use the Action URL, or when `cpTrigger` is empty to signify split front/back-end
        if (Craft::$app->getConfig()->getGeneral()->headlessMode || !Craft::$app->getConfig()->getGeneral()->cpTrigger) {
            // Craft adds the site selected in the control panel to CP URLs on multi-site installs, which depends on the
            // viewing user's site permissions. Providers need the one exact URI that was registered with them.
            return UrlHelper::removeParam(UrlHelper::cpUrl('metrix/auth/callback'), 'site');
        }

        $siteId = Craft::$app->getSites()->getCurrentSite()->id ?? Craft::$app->getSites()->getPrimarySite()->id;

        return UrlHelper::siteUrl('metrix/auth/callback', null, null, $siteId);
    }

    public function getDefaultScopes(): array
    {
        return [];
    }

    public function getAuthorizationUrlOptions(): array
    {
        // Use any auth options defined in config files
        $options = $this->authorizationOptions;

        // Combine default scopes at the provider level, with account level ones, and any in the config.
        $defaultScopes = $this->getOAuthProvider()->defaultScopes();
        $options['scope'] = array_values(array_unique(array_merge($defaultScopes, $this->getDefaultScopes(), $this->scopes)));

        return $options;
    }

    public function getToken(): ?Token
    {
        if ($this->id) {
            return Auth::getInstance()->getTokens()->getTokenByOwnerReference('metrix', $this->id);
        }

        return null;
    }

    public function request(string $method = 'GET', string $uri = '', array $options = [])
    {
        // Once a token has expired for good or been disconnected it's deleted, and every later request ends up here. Use
        // the same exception as the request that found it expired, so they all ask for a reconnect.
        $token = $this->getToken();
        $this->_requestTokenId = $token?->id;

        if ($this->getGrant() !== 'client_credentials' && !$token) {
            throw new OAuthTokenRefreshException('There is no stored token for this source. Connect it again to continue.');
        }

        return $this->_sendOAuthRequest($method, $uri, $options);
    }


    // Protected Methods
    // =========================================================================

    /**
     * Whether a stored token was connected after the last request, so it isn't the one that failed. Compares IDs, because
     * refreshing a token keeps its ID. A source that hasn't used `request()` can't tell, so this returns `false`.
     */
    protected function isTokenFromNewConnection(Token $token): bool
    {
        return $this->_requestTokenId !== false && $this->_requestTokenId !== $token->id;
    }
}
