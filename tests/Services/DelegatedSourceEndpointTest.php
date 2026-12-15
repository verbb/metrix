<?php

declare(strict_types=1);

use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\Metrix;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\Umami;

use yii\web\Response;

// Saves through the controller as someone who can edit sources, with or without the credentials permission.
function delegatedEndpointSave(array $params, bool $canManageCredentials = false): Response
{
    $permissions = ['metrix-sources'];

    if ($canManageCredentials) {
        $permissions[] = Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION;
    }

    NonAdminUser::loginWithPermissions($permissions);
    CpRequestContext::activate('actions/metrix/sources/save');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams($params);
    $controller = new SourcesController('sources', Metrix::$plugin);

    return $controller->actionSave();
}

function delegatedEndpointParams(SourceInterface $source, mixed $settings, string $name = 'Renamed self-hosted source'): array
{
    return [
        'sourceId' => $source->id,
        'type' => get_class($source),
        'name' => $name,
        'handle' => $source->handle,
        'enabled' => false,
        'types' => [get_class($source) => $settings],
    ];
}

function overrideRenameFixture(Sources $sources, string $handle, ?string $baseUrl): Umami
{
    $source = new Umami(array_filter([
        'name' => 'Override rename fixture',
        'handle' => $handle,
        'enabled' => false,
        'baseUrl' => $baseUrl,
        'apiKey' => 'stored-umami-key',
        'websiteId' => 'site-a',
    ], fn($value) => $value !== null));
    expect($sources->saveSource($source))->toBeTrue();

    return $source;
}

describe('Self-hosted endpoints for people without the credentials permission', function() {
    beforeEach(function() {
        $this->transaction = Craft::$app->getDb()->beginTransaction();
        $this->originalSources = Metrix::$plugin->getSources();
        Metrix::$plugin->set('sources', $this->sources = new Sources());
        $this->source = new Umami([
            'name' => 'Self-hosted Umami fixture',
            'handle' => 'selfHostedUmamiFixture',
            'enabled' => false,
            'baseUrl' => 'https://umami.example.test/',
            'apiKey' => 'stored-umami-key',
            'websiteId' => 'site-a',
        ]);
        expect($this->sources->saveSource($this->source))->toBeTrue();
    });

    afterEach(function() {
        $this->transaction->rollBack();
        Metrix::$plugin->set('sources', $this->originalSources);
    });

    it('saves ordinary changes and keeps an endpoint the form leaves out', function(string $type, array $config, array $settings) {
        $source = new $type(array_merge([
            'name' => 'Self-hosted fixture',
            'handle' => 'selfHostedFixture',
            'enabled' => false,
            'baseUrl' => 'https://analytics.example.test/',
        ], $config));
        expect($this->sources->saveSource($source))->toBeTrue();

        $response = delegatedEndpointSave(delegatedEndpointParams($source, $settings));
        $stored = $this->sources->getStoredSourceById($source->id);

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($stored->name)->toBe('Renamed self-hosted source')
            ->and($stored->baseUrl)->toBe('https://analytics.example.test/')
            ->and($stored->apiKey)->toBe($config['apiKey']);
    })->with([
        'Umami' => [Umami::class, ['apiKey' => 'stored-umami-key', 'websiteId' => 'site-a'], ['websiteId' => 'site-b']],
        'Plausible' => [Plausible::class, ['apiKey' => 'stored-plausible-key', 'siteId' => 'example.test'], ['siteId' => 'example.test']],
        'no settings posted' => [Umami::class, ['apiKey' => 'stored-umami-key', 'websiteId' => 'site-a'], []],
    ]);

    it('rejects a changed endpoint', function(mixed $settings) {
        $response = delegatedEndpointSave(delegatedEndpointParams($this->source, $settings));
        $stored = $this->sources->getStoredSourceById($this->source->id);

        expect(json_encode($response->data, JSON_THROW_ON_ERROR))->toContain('You do not have permission to change where source credentials are sent.')
            ->and($stored->name)->toBe('Self-hosted Umami fixture')
            ->and($stored->baseUrl)->toBe('https://umami.example.test/');
    })->with([
        'another URL' => [['baseUrl' => 'https://elsewhere.example.test/', 'websiteId' => 'site-a']],
        'the provider default' => [['baseUrl' => 'https://api.umami.is/', 'websiteId' => 'site-a']],
        'JSON-encoded settings' => ['{"baseUrl":"https://elsewhere.example.test/","websiteId":"site-a"}'],
    ]);

    it('never clears or resets an endpoint sent as empty', function(mixed $settings) {
        delegatedEndpointSave(delegatedEndpointParams($this->source, $settings));
        $stored = $this->sources->getStoredSourceById($this->source->id);

        // An empty value has always been read as "keep the saved one", so the rest of the change still saves.
        expect($stored->baseUrl)->toBe('https://umami.example.test/')
            ->and($stored->apiKey)->toBe('stored-umami-key')
            ->and($stored->name)->toBe('Renamed self-hosted source');
    })->with([
        'empty string' => [['baseUrl' => '', 'websiteId' => 'site-a']],
        'JSON null' => ['{"baseUrl":null,"websiteId":"site-a"}'],
    ]);

    it('restores nothing on a new source and still rejects its credentials', function() {
        $params = [
            'type' => Umami::class,
            'name' => 'New delegated source',
            'handle' => 'newDelegatedSource',
            'enabled' => false,
            'types' => [Umami::class => ['websiteId' => 'site-a']],
        ];

        delegatedEndpointSave($params);
        $created = $this->sources->getSourceByHandle('newDelegatedSource');

        expect($created?->baseUrl)->toBe('https://api.umami.is/');

        $params['handle'] = 'newDelegatedCredentials';
        $params['types'][Umami::class]['apiKey'] = 'their-own-key';
        $response = delegatedEndpointSave($params);

        expect(json_encode($response->data, JSON_THROW_ON_ERROR))->toContain('You do not have permission to add or change source credentials.')
            ->and($this->sources->getSourceByHandle('newDelegatedCredentials'))->toBeNull();
    });

    it('lets someone with the credentials permission change the endpoint', function() {
        $response = delegatedEndpointSave(delegatedEndpointParams($this->source, [
            'baseUrl' => 'https://elsewhere.example.test/',
            'apiKey' => 'stored-umami-key',
            'websiteId' => 'site-a',
        ]), true);
        $stored = $this->sources->getStoredSourceById($this->source->id);

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($stored->baseUrl)->toBe('https://elsewhere.example.test/')
            ->and($stored->name)->toBe('Renamed self-hosted source');
    });
});

describe('Renaming a source to a handle with config overrides', function() {
    beforeEach(function() {
        $this->transaction = Craft::$app->getDb()->beginTransaction();
        $this->originalSources = Metrix::$plugin->getSources();
        Metrix::$plugin->set('sources', $this->sources = new Sources());
        (new ReflectionProperty($this->sources, '_overrides'))->setValue($this->sources, [
            'sources' => [
                'configuredUmami' => [
                    'baseUrl' => 'https://configured.example.test/',
                ],
            ],
        ]);
    });

    afterEach(function() {
        $this->transaction->rollBack();
        Metrix::$plugin->set('sources', $this->originalSources);
    });

    it('rejects a rename to a handle with config overrides', function(?string $baseUrl, string $handle) {
        $source = overrideRenameFixture($this->sources, 'overrideRenameFixture', $baseUrl);
        $params = delegatedEndpointParams($source, ['websiteId' => 'site-a']);
        $params['handle'] = $handle;
        $response = delegatedEndpointSave($params);
        $responseBody = json_encode($response->data, JSON_THROW_ON_ERROR);
        $stored = $this->sources->getStoredSourceById($source->id);

        expect($responseBody)->toContain('You do not have permission to use a handle that has configuration overrides.')
            ->and($responseBody)->not->toContain('configured.example.test')
            ->and($stored->handle)->toBe('overrideRenameFixture')
            ->and($stored->name)->toBe('Override rename fixture');
    })->with([
        'self-hosted' => ['https://umami.example.test/', 'configuredUmami'],
        'self-hosted, padded handle' => ['https://umami.example.test/', 'configuredUmami '],
        'cloud' => [null, 'configuredUmami'],
        'cloud, padded handle' => [null, 'configuredUmami '],
    ]);

    it('still saves a rename to a handle without config overrides', function() {
        $source = overrideRenameFixture($this->sources, 'overrideRenameFixture', 'https://umami.example.test/');
        $params = delegatedEndpointParams($source, ['websiteId' => 'site-a']);
        $params['handle'] = 'plainRenamedHandle';
        $response = delegatedEndpointSave($params);
        $stored = $this->sources->getStoredSourceById($source->id);

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($stored->handle)->toBe('plainRenamedHandle')
            ->and($stored->baseUrl)->toBe('https://umami.example.test/');
    });

    it('still saves a source whose own handle has config overrides', function() {
        $source = overrideRenameFixture($this->sources, 'configuredUmami', 'https://umami.example.test/');
        // Saving leaves config-owned settings out of the database, so compare with what was actually stored.
        $storedBaseUrl = $this->sources->getStoredSourceById($source->id)->baseUrl;
        $response = delegatedEndpointSave(delegatedEndpointParams($source, ['websiteId' => 'site-b']));
        $stored = $this->sources->getStoredSourceById($source->id);

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($stored->websiteId)->toBe('site-b')
            ->and($stored->baseUrl)->toBe($storedBaseUrl);
    });

    it('lets someone with the credentials permission rename to a handle with config overrides', function() {
        $source = overrideRenameFixture($this->sources, 'overrideRenameFixture', 'https://umami.example.test/');
        $params = delegatedEndpointParams($source, [
            'baseUrl' => 'https://umami.example.test/',
            'apiKey' => 'stored-umami-key',
            'websiteId' => 'site-a',
        ]);
        $params['handle'] = 'configuredUmami';
        $response = delegatedEndpointSave($params, true);

        expect($response->data['message'] ?? null)->toBe('Source saved.')
            ->and($this->sources->getStoredSourceById($source->id)->handle)->toBe('configuredUmami');
    });
});
