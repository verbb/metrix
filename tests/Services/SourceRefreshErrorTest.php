<?php

declare(strict_types=1);

use craft\web\ErrorHandler;
use craft\web\Response as WebResponse;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Cloudflare;
use yii\db\Exception as DbException;

// With Dev Mode off, a failed Refresh beside a provider setting says why the provider refused, to the people Connect does.

const SOURCE_REFRESH_REASON = 'Cloudflare could not provide the requested data.';

// Craft's own handler with exception details off, which is what it decides when dev mode is off. Dev mode is a constant,
// so a test can't turn it off. Everything else is Craft's code.
class SourceRefreshErrorHandler extends ErrorHandler
{
    public function showExceptionDetails(): bool
    {
        return false;
    }

    public function render(Throwable $exception): void
    {
        $this->renderException($exception);
    }
}

beforeEach(function() {
    $this->refreshTransaction = Craft::$app->getDb()->beginTransaction();
    $this->mockedSources = Metrix::$plugin->getSources();
    $this->refreshResponse = Craft::$app->get('response');
    AdminUser::login();
});

afterEach(function() {
    $this->refreshTransaction->rollBack();
    Metrix::$plugin->set('sources', $this->mockedSources);
    Craft::$app->set('response', $this->refreshResponse);
});

/** Runs a source action with a mocked zone list and returns the JSON body the browser would get. */
function sendSourceRefreshAction(string $action, array $zones): mixed
{
    $source = new Cloudflare(['name' => 'Refresh error', 'handle' => 'refreshError' . bin2hex(random_bytes(5)), 'enabled' => false, 'apiToken' => 'fixture', 'zoneId' => 'zone']);
    $history = [];
    ProviderHttp::mock($source, [$zones], $history);

    // Hands the action the source with the mock in it.
    $sources = new class extends Sources {
        public mixed $mockedSource = null;

        public function getSourceByHandle(string $handle, bool $enabledOnly = false, bool $connectedOnly = false): ?SourceInterface
        {
            return $this->mockedSource;
        }

        public function getSourceById(int $id, bool $enabledOnly = false, bool $connectedOnly = false): ?SourceInterface
        {
            return $this->mockedSource;
        }
    };
    expect($sources->saveSource($source))->toBeTrue();
    $sources->mockedSource = $source;
    Metrix::$plugin->set('sources', $sources);

    CpRequestContext::activate("actions/metrix/sources/$action");
    Craft::$app->set('response', new class extends WebResponse {
        public function send(): void
        {
        }
    });
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams($action === 'refresh-settings'
        ? ['source' => $source->handle, 'setting' => 'zoneId', 'sourceData' => []]
        : ['type' => Cloudflare::class, 'sourceId' => $source->id]);
    $controller = new SourcesController('sources', Metrix::$plugin);

    try {
        $data = ($action === 'refresh-settings' ? $controller->actionRefreshSettings() : $controller->actionCheckConnection())->data;
    } catch (Throwable $e) {
        (new SourceRefreshErrorHandler())->render($e);
        $data = Craft::$app->getResponse()->data;
    }

    expect($history)->toHaveCount(1);

    return $data;
}

$refused = ['success' => false, 'errors' => [['code' => 9109, 'message' => 'Unauthorized to access requested resource']], 'result' => null];

it('sends the provider’s reason when a zone refresh fails', function() use ($refused) {
    expect(json_encode(sendSourceRefreshAction('refresh-settings', $refused)))->toContain(SOURCE_REFRESH_REASON);
});

it('sends the same reason from Connect', function() use ($refused) {
    expect(json_encode(sendSourceRefreshAction('check-connection', $refused)))->toContain(SOURCE_REFRESH_REASON);
});

it('sends the reason to someone who can manage credentials and isn’t an admin', function() use ($refused) {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix', 'metrix-sources', Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION]);

    expect(json_encode(sendSourceRefreshAction('refresh-settings', $refused)))->toContain(SOURCE_REFRESH_REASON);
});

it('doesn’t send the reason to someone who can’t manage credentials', function() use ($refused) {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix', 'metrix-sources']);

    expect(json_encode(sendSourceRefreshAction('refresh-settings', $refused)))
        ->toContain('A server error occurred.')
        ->not->toContain(SOURCE_REFRESH_REASON);
});

it('sends the zones when a refresh works', function() {
    expect(sendSourceRefreshAction('refresh-settings', ['success' => true, 'errors' => [], 'result' => [['id' => 'zone', 'name' => 'example.test']], 'result_info' => ['total_pages' => 1]]))
        ->toBe([['label' => 'example.test', 'value' => 'zone']]);
});

it('leaves a failure to save the options to Craft', function() {
    $sources = new class extends Sources {
        public function getSourceByHandle(string $handle, bool $enabledOnly = false, bool $connectedOnly = false): ?SourceInterface
        {
            return new class(['handle' => 'unsaved']) extends Cloudflare {
                public function fetchSourceSettings(string $settingsKey): ?array
                {
                    return [];
                }

                protected function setSettingCache(array $values): void
                {
                    throw new DbException('Fixture database failure');
                }
            };
        }
    };
    Metrix::$plugin->set('sources', $sources);
    CpRequestContext::activate('actions/metrix/sources/refresh-settings');
    Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
    Craft::$app->getRequest()->setBodyParams(['source' => 'unsaved', 'setting' => 'zoneId', 'sourceData' => []]);

    expect(fn() => (new SourcesController('sources', Metrix::$plugin))->actionRefreshSettings())->toThrow(DbException::class);
});
