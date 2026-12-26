<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\controllers\AuthController;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\Metrix;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\Umami;

use craft\helpers\Json;
use yii\base\Event;
use yii\web\BadRequestHttpException;
use yii\web\Response;

// A provider class that isn't in the plugin's own list.
class SaveChecksCustomSource extends Umami
{
}

function saveChecksPost(string $user, array $params): Response
{
    match ($user) {
        'admin' => AdminUser::login(),
        'credentials' => NonAdminUser::loginWithPermissions(['metrix-sources', Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION]),
        'sources' => NonAdminUser::loginWithPermissions(['metrix-sources']),
    };

    CpRequestContext::activate('actions/metrix/sources/save');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams($params);

    return (new SourcesController('sources', Metrix::$plugin))->actionSave();
}

function saveChecksParams(string $type, string $handle, array $settings, ?int $sourceId = null): array
{
    return [
        'sourceId' => $sourceId,
        'type' => $type,
        'name' => 'Saved ' . trim($handle),
        'handle' => $handle,
        'enabled' => false,
        'types' => [$type => $settings],
    ];
}

function saveChecksOverrides(Sources $sources, array $overrides): void
{
    (new ReflectionProperty($sources, '_overrides'))->setValue($sources, ['sources' => $overrides]);
}

beforeEach(function() {
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $this->sources = new Sources());
});

afterEach(function() {
    $this->transaction->rollBack();
    Metrix::$plugin->set('sources', $this->originalSources);
});

describe('Handles with spaces around them', function() {
    it('checks a new source against the config for the handle it will be saved with', function(string $user, string $handle, string $apiKey) {
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiKey' => $apiKey]]);

        $response = saveChecksPost($user, saveChecksParams(Umami::class, $handle, ['baseUrl' => 'https://elsewhere.example.test/']));

        expect($response->data['errors'] ?? [])->toHaveKey('apiKey')
            ->and($this->sources->getSourceByHandle('configuredSource'))->toBeNull();
    })->with(['sources', 'credentials'])->with([
        'no spaces' => 'configuredSource',
        'space before' => ' configuredSource',
        'tab after' => "configuredSource\t",
    ])->with(['configured-key-marker', '$METRIX_CONFIG_KEY']);

    it('still trims and saves the handle of a new source', function(string $user) {
        $response = saveChecksPost($user, saveChecksParams(Umami::class, ' plainSource ', ['websiteId' => 'site-a']));

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getSourceByHandle('plainSource')?->websiteId)->toBe('site-a');
    })->with(['admin', 'credentials', 'sources']);

    it('still saves a new source on a handle whose config has no credentials', function() {
        saveChecksOverrides($this->sources, ['configuredSource' => ['websiteId' => 'configured-site']]);

        $response = saveChecksPost('sources', saveChecksParams(Umami::class, 'configuredSource', []));

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getSourceByHandle('configuredSource')?->websiteId)->toBe('configured-site');
    });
});

describe('Renaming a source to a handle with config credentials', function() {
    beforeEach(function() {
        $this->source = new Matomo([
            'name' => 'Save checks fixture',
            'handle' => 'ownSource',
            'enabled' => false,
            'apiUrl' => 'https://elsewhere.example.test',
            'apiToken' => 'their-own-token',
            'siteId' => '1',
        ]);
        expect($this->sources->saveSource($this->source))->toBeTrue();
        $this->settings = ['apiUrl' => 'https://elsewhere.example.test', 'apiToken' => 'their-own-token', 'siteId' => '1'];
    });

    it('refuses to send them to the source’s own endpoint', function(string $handle, string $apiToken) {
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiToken' => $apiToken]]);

        $response = saveChecksPost('credentials', saveChecksParams(Matomo::class, $handle, $this->settings, $this->source->id));

        expect($response->data['errors']['handle'] ?? null)->toBe(['You do not have permission to use a handle that has configuration overrides.'])
            ->and($this->sources->getStoredSourceById($this->source->id)->handle)->toBe('ownSource');
    })->with([
        'no spaces' => 'configuredSource',
        'space before' => ' configuredSource',
    ])->with(['configured-token-marker', '$METRIX_CONFIG_TOKEN']);

    it('still allows it when nothing new can reach that endpoint', function(array $overrides) {
        saveChecksOverrides($this->sources, ['configuredSource' => $overrides]);

        $response = saveChecksPost('credentials', saveChecksParams(Matomo::class, 'configuredSource', $this->settings, $this->source->id));

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getStoredSourceById($this->source->id)->handle)->toBe('configuredSource');
    })->with([
        'the config sets the endpoint too' => [['apiToken' => '$METRIX_CONFIG_TOKEN', 'apiUrl' => 'https://configured.example.test']],
        'the config has no credentials' => [['siteId' => '2']],
        'the source already has that credential' => [['apiToken' => 'their-own-token']],
    ]);

    it('still allows it for a provider without an endpoint setting', function() {
        $source = new Fathom(['name' => 'Fathom fixture', 'handle' => 'ownFathom', 'enabled' => false, 'apiKey' => 'their-own-key', 'siteId' => 'site-a']);
        expect($this->sources->saveSource($source))->toBeTrue();
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiKey' => '$METRIX_CONFIG_KEY']]);

        $response = saveChecksPost('credentials', saveChecksParams(Fathom::class, 'configuredSource', ['apiKey' => 'their-own-key', 'siteId' => 'site-a'], $source->id));

        expect($response->data['message'] ?? null)->toBe('Source saved.');
    });

    it('still lets admins do it', function() {
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiToken' => '$METRIX_CONFIG_TOKEN']]);

        $response = saveChecksPost('admin', saveChecksParams(Matomo::class, 'configuredSource', $this->settings, $this->source->id));

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getStoredSourceById($this->source->id)->handle)->toBe('configuredSource');
    });
});

describe('Provider types', function() {
    it('refuses a type that is not the exact name of a registered provider', function(string $user, mixed $type) {
        $params = saveChecksParams(Umami::class, 'typeFixture', []);
        $params['type'] = $type;

        if (is_string($type)) {
            $params['types'] = [$type => ['baseUrl' => 'https://elsewhere.example.test/']];
        }

        expect(fn() => saveChecksPost($user, $params))->toThrow(BadRequestHttpException::class, 'Invalid source type.')
            ->and($this->sources->getSourceByHandle('typeFixture'))->toBeNull();
    })->with(['admin', 'credentials', 'sources'])->with([
        'another case' => strtolower(Umami::class),
        'leading backslash' => '\\' . Umami::class,
        'unknown class' => 'modules\\nowhere\\NoSource',
        'array' => [[Umami::class]],
        'none' => null,
    ]);

    it('refuses to change a saved source to one', function() {
        $source = new Umami(['name' => 'Save checks fixture', 'handle' => 'typeFixture', 'enabled' => false, 'websiteId' => 'site-a']);
        expect($this->sources->saveSource($source))->toBeTrue();

        expect(fn() => saveChecksPost('sources', saveChecksParams(strtolower(Umami::class), 'typeFixture', ['apiKey' => 'their-own-key'], $source->id)))
            ->toThrow(BadRequestHttpException::class, 'Invalid source type.')
            ->and($this->sources->getStoredSourceById($source->id))->toBeInstanceOf(Umami::class);
    });

    it('still saves a registered custom provider', function() {
        $handler = function($event) {
            $event->types[] = SaveChecksCustomSource::class;
        };
        Event::on(Sources::class, Sources::EVENT_REGISTER_SOURCE_TYPES, $handler);

        try {
            $response = saveChecksPost('sources', saveChecksParams(SaveChecksCustomSource::class, 'customFixture', ['websiteId' => 'site-a']));
        } finally {
            Event::off(Sources::class, Sources::EVENT_REGISTER_SOURCE_TYPES, $handler);
        }

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getSourceByHandle('customFixture'))->toBeInstanceOf(SaveChecksCustomSource::class);
    });

    it('still saves a source whose own provider is no longer registered', function() {
        $source = new SaveChecksCustomSource(['name' => 'Save checks fixture', 'handle' => 'customFixture', 'enabled' => false, 'websiteId' => 'site-a']);
        expect($this->sources->saveSource($source))->toBeTrue();

        $response = saveChecksPost('sources', saveChecksParams(SaveChecksCustomSource::class, 'customFixture', ['websiteId' => 'site-b'], $source->id));

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getStoredSourceById($source->id)->websiteId)->toBe('site-b');
    });
});

describe('Credentials in responses', function() {
    it('leaves out a credential the form hides', function(string $user, bool $enabled, string $message) {
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiKey' => 'config-secret']]);
        $source = new Umami(['name' => 'Configured source', 'handle' => 'configuredSource', 'enabled' => false]);
        expect($this->sources->saveSource($source))->toBeTrue();

        // Enabling it without a website ID is refused, which returns the source as well.
        $params = saveChecksParams(Umami::class, 'configuredSource', [], $source->id);
        $response = saveChecksPost($user, ['enabled' => $enabled] + $params);

        expect($response->data['message'])->toBe($message)
            ->and($response->data['source']['handle'])->toBe('configuredSource')
            ->and($response->data['source']['apiKey'])->toBe('')
            ->and(Json::encode($response->data))->not->toContain('config-secret')
            ->and($response->data['errors'] ?? [])->toHaveCount($enabled ? 1 : 0);
    })->with(['admin', 'credentials'])->with([
        'saved' => [false, 'Source saved.'],
        'refused' => [true, 'Couldn’t save source.'],
    ]);

    it('still returns the values the form shows', function() {
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiKey' => '$METRIX_TEST_KEY']]);

        // The app keeps one response, so read each answer before the next save.
        $reference = saveChecksPost('admin', saveChecksParams(Umami::class, 'configuredSource', []))->data;
        $typed = saveChecksPost('admin', saveChecksParams(Umami::class, 'typedSource', ['apiKey' => 'typed-key']))->data;

        expect($reference['source']['apiKey'])->toBe('$METRIX_TEST_KEY')
            ->and($typed['source']['apiKey'])->toBe('typed-key');
    });

    it('leaves it out when the handle is refused', function() {
        saveChecksOverrides($this->sources, ['configuredSource' => ['apiKey' => 'config-secret']]);

        // This user can't put the source on a handle whose config has a credential, which returns it before saving.
        $source = new Umami(['name' => 'Other source', 'handle' => 'otherSource', 'enabled' => false, 'baseUrl' => 'https://elsewhere.example.test/']);
        expect($this->sources->saveSource($source))->toBeTrue();
        $response = saveChecksPost('credentials', saveChecksParams(Umami::class, 'configuredSource', ['baseUrl' => 'https://elsewhere.example.test/'], $source->id));

        expect($response->data['errors'])->toHaveKey('handle')
            ->and($response->data['source']['handle'])->toBe('configuredSource')
            ->and(Json::encode($response->data))->not->toContain('config-secret');
    });

    it('leaves it out when a source is disconnected', function(string $type) {
        saveChecksOverrides($this->sources, ['configuredSource' => ['clientSecret' => 'config-secret']]);
        $source = new GoogleAnalytics(['name' => 'Configured source', 'handle' => 'configuredSource', 'enabled' => false, 'propertyId' => 'properties/1']);
        expect($this->sources->saveSource($source))->toBeTrue();
        Craft::$app->getDb()->createCommand()->update('{{%metrix_sources}}', ['type' => $type], ['id' => $source->id])->execute();
        Metrix::$plugin->set('sources', $this->sources = new Sources());
        saveChecksOverrides($this->sources, ['configuredSource' => ['clientSecret' => 'config-secret']]);

        NonAdminUser::loginWithPermissions(['metrix-sources', Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION]);
        CpRequestContext::activate('actions/metrix/auth/disconnect');
        $request = Craft::$app->getRequest();
        $request->getHeaders()->set('Accept', 'application/json');
        $request->setBodyParams(['source' => 'configuredSource']);

        $response = (new AuthController('auth', Metrix::$plugin))->actionDisconnect();

        expect($response->data['source']['handle'])->toBe('configuredSource')
            ->and(Json::encode($response->data))->toContain('properties')->not->toContain('config-secret');
    })->with([
        'its provider' => GoogleAnalytics::class,
        'a missing provider' => 'modules\\sources\\Removed',
    ]);
});
