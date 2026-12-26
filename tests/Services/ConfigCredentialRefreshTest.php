<?php

declare(strict_types=1);

use craft\web\View;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\Matomo;

// The source form shows an API key written in `config/metrix.php` as blank. Refreshing the site list posts that blank
// value, and still uses the key from the config file.

// The refresh builds its client after reading the posted settings, so the mock has to go in when the client is built.
// It answers in memory, so nothing can reach Fathom.
class ConfigCredentialFathom extends Fathom
{
    public static array $keys = [];

    public function getClient(): Client
    {
        if ($this->_client) {
            return $this->_client;
        }

        $config = parent::getClient()->getConfig();
        $config['handler'] = HandlerStack::create(function(RequestInterface $request) {
            self::$keys[] = $request->getHeaderLine('Authorization');
            $json = ['Content-Type' => 'application/json'];

            return Create::promiseFor($request->getHeaderLine('Authorization') === 'Bearer fixture-key'
                ? new Response(200, $json, '{"data":[{"id":"ABCDEFGH","name":"Example"}],"has_more":false}')
                : new Response(401, $json, '{"error":"Unauthenticated."}'));
        });

        return $this->_client = new Client($config);
    }
}

beforeEach(function() {
    ConfigCredentialFathom::$keys = [];
    $this->configTransaction = Craft::$app->getDb()->beginTransaction();
    $this->configSources = Metrix::$plugin->getSources();
    $this->configHandle = 'configRefresh' . bin2hex(random_bytes(5));
    AdminUser::login();
});

afterEach(function() {
    $this->configTransaction->rollBack();
    Metrix::$plugin->set('sources', $this->configSources);
});

function saveConfigCredentialSource(string $handle, ?string $storedKey, array $override): Sources
{
    Metrix::$plugin->set('sources', $sources = new Sources());
    // What `config/metrix.php` returns.
    (new ReflectionProperty($sources, '_overrides'))->setValue($sources, ['sources' => [$handle => $override]]);
    expect($sources->saveSource(new ConfigCredentialFathom(['name' => 'Config refresh', 'handle' => $handle, 'enabled' => false, 'apiKey' => $storedKey])))->toBeTrue();

    return $sources;
}

/** Clicks Refresh beside Site ID, with the provider fields as the form holds them. */
function refreshConfigCredentialSource(string $handle, string $formKey): array
{
    CpRequestContext::activate('actions/metrix/sources/refresh-settings');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams([
        'source' => $handle,
        'setting' => 'siteId',
        'sourceData' => ['apiKey' => $formKey, 'siteId' => ''],
    ]);

    try {
        return ['failure' => null, 'options' => (new SourcesController('sources', Metrix::$plugin))->actionRefreshSettings()->data];
    } catch (Throwable $e) {
        return ['failure' => $e->getMessage(), 'options' => null];
    }
}

it('refreshes the site list with an API key from the config file', function() {
    $sources = saveConfigCredentialSource($this->configHandle, null, ['apiKey' => 'fixture-key']);

    // The form leaves the key out, so the browser posts it blank.
    CpRequestContext::activate('metrix/sources/' . $this->configHandle, 'GET');
    $view = Craft::$app->getView();
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);

    try {
        expect($sources->getSourceByHandle($this->configHandle)->getSettingsHtml())->not->toContain('fixture-key');
    } finally {
        $view->setTemplateMode($templateMode);
    }

    $result = refreshConfigCredentialSource($this->configHandle, '');

    expect($result['failure'])->toBeNull('Sent: ' . json_encode(ConfigCredentialFathom::$keys) . '. Message: ' . $result['failure'])
        ->and($result['options'])->toBe([['label' => 'Example', 'value' => 'ABCDEFGH']]);
});

it('connects with an API key from the config file', function() {
    $sources = saveConfigCredentialSource($this->configHandle, null, ['apiKey' => 'fixture-key']);

    expect($sources->getSourceByHandle($this->configHandle)->checkConnection(false))->toBeTrue()
        ->and(ConfigCredentialFathom::$keys)->toBe(['Bearer fixture-key']);
});

it('refreshes the site list with an API key saved in the control panel', function() {
    saveConfigCredentialSource($this->configHandle, 'fixture-key', []);

    expect(refreshConfigCredentialSource($this->configHandle, 'fixture-key'))
        ->toBe(['failure' => null, 'options' => [['label' => 'Example', 'value' => 'ABCDEFGH']]]);
});

it('uses a key entered in the form instead of the one from the config file', function() {
    saveConfigCredentialSource($this->configHandle, null, ['apiKey' => 'fixture-key']);
    refreshConfigCredentialSource($this->configHandle, 'entered-key');

    expect(ConfigCredentialFathom::$keys)->toBe(['Bearer entered-key']);
});

// Answers in memory and records where each request goes and with which token.
class ConfigCredentialMatomo extends Matomo
{
    public static array $requests = [];

    public function request(string $method, string $url, array $options = []): mixed
    {
        self::$requests[] = [$this->getApiUrl(), (string)$this->getApiToken()];

        return [];
    }
}

it('doesn’t send a key from the config file to an address that isn’t saved', function(bool $admin) {
    ConfigCredentialMatomo::$requests = [];
    Metrix::$plugin->set('sources', $sources = new Sources());
    (new ReflectionProperty($sources, '_overrides'))->setValue($sources, ['sources' => [$this->configHandle => ['apiToken' => 'fixture-token']]]);
    expect($sources->saveSource(new ConfigCredentialMatomo(['name' => 'Config refresh', 'handle' => $this->configHandle, 'enabled' => false, 'apiUrl' => 'https://saved.example.test'])))->toBeTrue();

    if (!$admin) {
        NonAdminUser::loginWithPermissions(['metrix-sources', Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION]);
    }

    foreach (['https://saved.example.test', 'https://other.example.test'] as $apiUrl) {
        // A refresh changes the memoized source, so start each request from the saved one.
        (new ReflectionProperty($sources, '_sources'))->setValue($sources, null);
        CpRequestContext::activate('actions/metrix/sources/refresh-settings');
        Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
        Craft::$app->getRequest()->setBodyParams([
            'source' => $this->configHandle,
            'setting' => 'siteId',
            'sourceData' => ['apiUrl' => $apiUrl, 'apiToken' => '', 'siteId' => ''],
        ]);
        (new SourcesController('sources', Metrix::$plugin))->actionRefreshSettings();
    }

    expect(ConfigCredentialMatomo::$requests)->toBe([
        ['https://saved.example.test', 'fixture-token'],
        ['https://other.example.test', ''],
    ]);
})->with(['admin' => [true], 'credentials manager' => [false]]);
