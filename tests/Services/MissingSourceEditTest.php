<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Cloudflare;
use verbb\metrix\sources\MissingSource;
use verbb\metrix\sources\Plausible;

use craft\db\Query;
use craft\helpers\Json;
use craft\web\View;

const MISSING_EDIT_TYPE = 'modules\\gone\\GoneSource';
const MISSING_EDIT_SETTINGS = ['region' => 'eu', 'apiToken' => 'gone-token-marker', 'siteRef' => 'abc'];

beforeEach(function() {
    $this->missingTransaction = Craft::$app->getDb()->beginTransaction();
    $this->missingSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $sources = new Sources());

    // Stored the way a custom source looks once the module that registered its class is gone.
    $source = new Plausible(['name' => 'Gone provider', 'handle' => 'goneProvider', 'enabled' => true, 'apiKey' => 'fixture', 'siteId' => 'example.test']);
    expect($sources->saveSource($source))->toBeTrue();
    Craft::$app->getDb()->createCommand()->update('{{%metrix_sources}}', [
        'type' => MISSING_EDIT_TYPE,
        'settings' => Json::encode(MISSING_EDIT_SETTINGS),
    ], ['id' => $source->id])->execute();
    Metrix::$plugin->set('sources', new Sources());

    $this->missingSourceId = $source->id;
});

afterEach(function() {
    $this->missingTransaction->rollBack();
    Metrix::$plugin->set('sources', $this->missingSources);
});

function missingEditRow(int $id): array
{
    $row = (new Query())->from('{{%metrix_sources}}')->where(['id' => $id])->one();
    $row['settings'] = Json::decodeIfJson($row['settings']);

    return $row;
}

function missingEditSave(array $params): \yii\web\Response
{
    CpRequestContext::activate('actions/metrix/sources/save');
    $request = Craft::$app->getRequest();
    $request->getHeaders()->set('Accept', 'application/json');
    $request->setBodyParams($params);

    return (new SourcesController('sources', Metrix::$plugin))->actionSave();
}

it('opens a source with a missing provider class on that type with a notice', function() {
    $admin = AdminUser::login();
    CpRequestContext::activate('metrix/sources/goneProvider', 'GET');

    $controller = new class('sources', Metrix::$plugin) extends SourcesController {
        public array $variables = [];

        public function renderTemplate(string $template, array $variables = [], ?string $templateMode = null): \yii\web\Response
        {
            $this->variables = $variables;

            return new \craft\web\Response();
        }
    };
    $controller->actionEdit('goneProvider');
    $variables = $controller->variables;

    expect($variables['source'])->toBeInstanceOf(MissingSource::class)
        ->and($variables['sourceOptions'][0])->toBe(['value' => MISSING_EDIT_TYPE, 'label' => MISSING_EDIT_TYPE]);

    // Render the page body without the CP layout, which needs a full web request.
    $view = Craft::$app->getView();
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $loader = $twig->getLoader();
    $twig->setLoader(new \Twig\Loader\ChainLoader([
        new \Twig\Loader\ArrayLoader(['metrix/_layouts' => '{% block content %}{% endblock %}{% block details %}{% endblock %}']),
        $loader,
    ]));
    $session = Craft::$app->get('session');
    Craft::$app->set('session', new class() extends \yii\web\Session {
        public function getFlash($key, $defaultValue = null, $delete = false): mixed
        {
            return $defaultValue;
        }
    });

    try {
        // Twig keeps its globals for the whole run, so an earlier test may have set `currentUser` before anyone logged in.
        $html = $view->renderTemplate('metrix/sources/_edit', $variables + ['currentUser' => $admin]);
    } finally {
        $twig->setLoader($loader);
        $view->setTemplateMode($templateMode);
        Craft::$app->set('session', $session);
    }

    // The provider settings panels hold Vue markup that DOMDocument can't parse, so read the select directly.
    preg_match('/<select[^>]*name="type"[^>]*>(.*?)<\/select>/s', $html, $select);
    preg_match_all('/<option value="([^"]*)"\s+selected/', $select[1] ?? '', $selected);
    preg_match('/<div class="missing-component pane">(.*?)<\/div>/s', $html, $notice);

    expect($selected[1])->toBe([MISSING_EDIT_TYPE])
        ->and(html_entity_decode($notice[1] ?? ''))->toContain(MISSING_EDIT_TYPE);
});

it('keeps the stored type and settings when a source with a missing provider is saved', function(?string $type) {
    AdminUser::login();
    $response = missingEditSave([
        'sourceId' => $this->missingSourceId,
        'type' => $type,
        'name' => 'Gone provider renamed',
        'handle' => 'goneProvider',
        'enabled' => false,
    ]);
    $row = missingEditRow($this->missingSourceId);

    expect($response->data['message'] ?? null)->toBe('Source saved.')
        ->and($row['type'])->toBe(MISSING_EDIT_TYPE)
        ->and($row['settings'])->toBe(MISSING_EDIT_SETTINGS)
        ->and($row['name'])->toBe('Gone provider renamed')
        ->and((bool)$row['enabled'])->toBeFalse();

    // The class loads again once it's available, so nothing is lost while it's missing.
    expect(Metrix::$plugin->getSources()->getSourceById($this->missingSourceId)->expectedType)->toBe(MISSING_EDIT_TYPE);
})->with([
    'provider left as is' => MISSING_EDIT_TYPE,
    'no provider posted' => null,
]);

it('keeps a missing provider for sources-only managers without returning its settings', function() {
    NonAdminUser::loginWithPermissions(['metrix-sources']);
    $response = missingEditSave([
        'sourceId' => $this->missingSourceId,
        'type' => MISSING_EDIT_TYPE,
        'name' => 'Gone provider',
        'handle' => 'goneProvider',
        'enabled' => false,
    ]);
    $row = missingEditRow($this->missingSourceId);

    expect($response->data['message'] ?? null)->toBe('Source saved.')
        ->and($row['type'])->toBe(MISSING_EDIT_TYPE)
        ->and($row['settings'])->toBe(MISSING_EDIT_SETTINGS)
        ->and((bool)$row['enabled'])->toBeFalse()
        ->and(Json::encode($response->data))->not->toContain('gone-token-marker');
});

it('still converts a source with a missing provider when another provider is picked', function() {
    AdminUser::login();
    $response = missingEditSave([
        'sourceId' => $this->missingSourceId,
        'type' => Cloudflare::class,
        'name' => 'Gone provider',
        'handle' => 'goneProvider',
        'enabled' => false,
        'types' => [Cloudflare::class => ['apiToken' => 'new-token', 'zoneId' => 'new-zone']],
    ]);
    $row = missingEditRow($this->missingSourceId);

    expect($response->data['message'] ?? null)->toBe('Source saved.')
        ->and($row['type'])->toBe(Cloudflare::class)
        ->and($row['settings'])->toMatchArray(['apiToken' => 'new-token', 'zoneId' => 'new-zone']);
});

it('stores a missing source under the type it expects', function() {
    $sources = Metrix::$plugin->getSources();
    $source = $sources->getSourceById($this->missingSourceId);
    $source->enabled = false;

    expect($sources->saveSource($source))->toBeTrue();

    $row = missingEditRow($this->missingSourceId);

    expect($row['type'])->toBe(MISSING_EDIT_TYPE)
        ->and($row['settings'])->toBe(MISSING_EDIT_SETTINGS);
});
