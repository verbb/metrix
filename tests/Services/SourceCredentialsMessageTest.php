<?php

declare(strict_types=1);

use craft\web\Response as WebResponse;
use craft\web\View;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use verbb\metrix\Metrix;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\helpers\SourceSecurity;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Plausible;
use yii\web\Response;
use yii\web\Session;

// Someone with Sources but not Manage source credentials and connections must not be told that a new source's credentials
// are configured, and a save that fails because they're missing must say so. No provider is called.

const CREDENTIALS_CONFIGURED_MESSAGE = 'Credential values are configured and hidden.';

beforeEach(function() {
    $this->credentialsTransaction = Craft::$app->getDb()->beginTransaction();
    $this->originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', new Sources());
});

afterEach(function() {
    $this->credentialsTransaction->rollBack();
    Metrix::$plugin->set('sources', $this->originalSources);
});

function credentialsMessageLogin(bool $canManageCredentials): \craft\elements\User
{
    return NonAdminUser::loginWithPermissions(array_merge(
        ['metrix-sources'],
        $canManageCredentials ? [Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION] : [],
    ));
}

// Renders the real source form without the control panel layout, as MissingSourceEditTest does.
function credentialsMessageForm(?string $handle, ?SourceInterface $source, bool $canManageCredentials): string
{
    $user = credentialsMessageLogin($canManageCredentials);
    CpRequestContext::activate('metrix/sources/' . ($handle ?? 'new'), 'GET');

    $controller = new class('sources', Metrix::$plugin) extends SourcesController {
        public array $variables = [];

        public function renderTemplate(string $template, array $variables = [], ?string $templateMode = null): Response
        {
            $this->variables = $variables;

            return new WebResponse();
        }
    };
    $controller->actionEdit($handle, $source);

    $view = Craft::$app->getView();
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $loader = $twig->getLoader();
    $twig->setLoader(new ChainLoader([
        new ArrayLoader(['metrix/_layouts' => '{% block content %}{% endblock %}{% block details %}{% endblock %}']),
        $loader,
    ]));
    $session = Craft::$app->get('session');
    Craft::$app->set('session', new class() extends Session {
        public function getFlash($key, $defaultValue = null, $delete = false): mixed
        {
            return $defaultValue;
        }
    });

    try {
        return $view->renderTemplate('metrix/sources/_edit', $controller->variables + ['currentUser' => $user]);
    } finally {
        $twig->setLoader($loader);
        $view->setTemplateMode($templateMode);
        Craft::$app->set('session', $session);
    }
}

// The settings panel of the selected provider. The other providers' panels are in the page too, but hidden.
function selectedProviderPanel(string $html): string
{
    foreach (array_slice(explode('<div class="source-settings-', $html), 1) as $panel) {
        if (!str_contains(strstr($panel, '>', true), 'hidden')) {
            return $panel;
        }
    }

    return '';
}

// Saves a new Plausible source with Enabled on and no API key, then renders the form the way the failed save does.
function failedCredentialsSave(bool $canManageCredentials): array
{
    $params = [
        'type' => Plausible::class,
        'name' => 'New delegated source',
        'handle' => 'newDelegatedSource',
        'enabled' => true,
        'types' => [Plausible::class => ['siteId' => 'example.test']],
    ];
    credentialsMessageLogin($canManageCredentials);
    CpRequestContext::activate('actions/metrix/sources/save');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams($params);
    $data = (new SourcesController('sources', Metrix::$plugin))->actionSave()->data;
    $errors = $data['errors'] ?? [];

    $source = Metrix::$plugin->getSources()->createSource([
        'type' => $params['type'],
        'name' => $params['name'],
        'handle' => $params['handle'],
        'enabled' => true,
        'settings' => $params['types'][Plausible::class],
    ]);
    $source = $canManageCredentials ? $source : SourceSecurity::redactedSource($source);
    $source->addErrors($errors);

    return [$errors, credentialsMessageForm(null, $source, $canManageCredentials), $data['message'] ?? ''];
}

it('does not say the credentials of a new source are configured', function() {
    $panel = selectedProviderPanel(credentialsMessageForm(null, new Plausible(), false));

    expect($panel)->toContain('Site ID')
        ->and($panel)->not->toContain(CREDENTIALS_CONFIGURED_MESSAGE);
});

it('says why a new source could not be saved with Enabled on', function() {
    [$errors, $html, $message] = failedCredentialsSave(false);

    expect(array_keys($errors))->toBe(['apiKey']);

    expect($message)->toContain('credentials have to be added')
        ->and(selectedProviderPanel($html))->not->toContain(CREDENTIALS_CONFIGURED_MESSAGE);
});

it('still says the credentials are hidden on a source that has them', function() {
    $source = new Plausible(['name' => 'Configured source', 'handle' => 'configuredSource', 'enabled' => false, 'apiKey' => 'hidden-key-marker', 'siteId' => 'example.test']);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue();
    Metrix::$plugin->set('sources', new Sources());

    $html = credentialsMessageForm('configuredSource', null, false);

    expect(selectedProviderPanel($html))->toContain(CREDENTIALS_CONFIGURED_MESSAGE)
        ->and($html)->not->toContain('hidden-key-marker');
});

it('shows the API key error to someone who can manage credentials', function() {
    [$errors, $html] = failedCredentialsSave(true);

    expect(array_keys($errors))->toBe(['apiKey'])
        ->and(html_entity_decode($html, ENT_QUOTES))->toContain($errors['apiKey'][0]);
});

it('says an existing source has no credentials, and why it could not be enabled', function() {
    $source = new Plausible(['name' => 'Unfinished source', 'handle' => 'unfinishedSource', 'enabled' => false, 'siteId' => 'example.test']);
    expect(Metrix::$plugin->getSources()->saveSource($source))->toBeTrue();
    Metrix::$plugin->set('sources', new Sources());

    expect(selectedProviderPanel(credentialsMessageForm('unfinishedSource', null, false)))->toContain('Credentials haven’t been added')
        ->not->toContain(CREDENTIALS_CONFIGURED_MESSAGE);

    credentialsMessageLogin(false);
    CpRequestContext::activate('actions/metrix/sources/save');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams([
        'sourceId' => $source->id,
        'type' => Plausible::class,
        'name' => $source->name,
        'handle' => $source->handle,
        'enabled' => true,
        'types' => [Plausible::class => ['siteId' => 'example.test']],
    ]);
    $data = (new SourcesController('sources', Metrix::$plugin))->actionSave()->data;

    expect($data['message'])->toContain('credentials have to be added');
});

it('keeps the usual message when a save fails for another reason', function() {
    credentialsMessageLogin(false);
    CpRequestContext::activate('actions/metrix/sources/save');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams([
        'type' => Plausible::class,
        'name' => '',
        'handle' => 'unnamedSource',
        'enabled' => false,
        'types' => [Plausible::class => ['siteId' => 'example.test']],
    ]);
    $data = (new SourcesController('sources', Metrix::$plugin))->actionSave()->data;

    expect($data['message'])->toBe('Couldn’t save source.')
        ->and($data['errors'])->toHaveKey('name');
});

it('only suggests turning Enabled off when that would help', function(bool $enabled) {
    // A custom source can require its credentials even when it's disabled.
    $source = new Plausible(['name' => 'Custom', 'handle' => 'customSource', 'enabled' => $enabled]);
    $source->addError('apiKey', 'API key cannot be blank.');

    expect(SourceSecurity::isMissingRequiredCredentials($source))->toBe($enabled);
})->with([true, false]);
