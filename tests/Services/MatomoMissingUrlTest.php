<?php

declare(strict_types=1);

use craft\web\Response as WebResponse;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\helpers\ProviderUrl;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Matomo;

// The setup guide connects a source before it's enabled, when its URL isn't required yet. The address lookup is faked to
// find nothing, so no request can leave.

beforeEach(function() {
    $this->transaction = Craft::$app->getDb()->beginTransaction();
    $this->originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $this->sources = new Sources());

    // Saves a disabled source, as the setup guide says to, and returns the instance the controller will use.
    $this->saved = function(string $type, array $settings) {
        $suffix = bin2hex(random_bytes(5));
        $source = new $type(['name' => 'Missing URL ' . $suffix, 'handle' => 'missingUrl' . $suffix, 'enabled' => false] + $settings);
        expect($this->sources->saveSource($source))->toBeTrue(json_encode($source->getErrors()));

        return $this->sources->getSourceById($source->id);
    };
    $this->connect = function(int $sourceId): WebResponse {
        AdminUser::login();
        CpRequestContext::activate('actions/metrix/sources/check-connection');
        // The app keeps one response across tests, so start from a clean one.
        Craft::$app->set('response', Craft::createObject(WebResponse::class));
        $request = Craft::$app->getRequest();
        $request->getHeaders()->set('Accept', 'application/json');
        $request->setBodyParams(['sourceId' => $sourceId]);
        ProviderUrl::setResolver(static fn() => []);

        return (new SourcesController('sources', Metrix::$plugin))->actionCheckConnection();
    };
});

afterEach(function() {
    ProviderUrl::setResolver(null);
    $this->transaction->rollBack();
    Metrix::$plugin->set('sources', $this->originalSources);
    AdminUser::logout();
});

it('says Matomo’s API URL is missing when connecting without one', function(?string $apiUrl) {
    $source = ($this->saved)(Matomo::class, ['apiUrl' => $apiUrl, 'apiToken' => 'fixture']);
    expect($source->getApiUrl())->toBeIn([null, '']);

    $response = ($this->connect)($source->id);

    expect($response->data['message'] ?? '')->toContain('Matomo’s API URL is empty.')
        ->and($source->isConnected())->toBeFalse();
})->with([
    'an unset environment variable' => ['$METRIX_TEST_UNSET_URL'],
    'not set' => [null],
    'blank' => [''],
]);

it('connects once Matomo’s API URL is set', function() {
    $source = ($this->saved)(Matomo::class, ['apiUrl' => 'https://matomo.example.test/', 'apiToken' => 'fixture']);
    $history = [];
    ProviderHttp::mock($source, [['value' => '5.0.0']], $history);
    $response = ($this->connect)($source->id);

    expect($response->data['success'] ?? null)->toBeTrue(json_encode($response->data))
        ->and($history)->toHaveCount(1);
});
