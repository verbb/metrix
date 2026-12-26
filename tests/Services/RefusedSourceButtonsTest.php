<?php

declare(strict_types=1);

use craft\base\ModelInterface;
use craft\db\Query;
use craft\web\Response as WebResponse;
use craft\web\View;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\auth\Auth;
use verbb\auth\models\Token;
use verbb\metrix\Metrix;
use verbb\metrix\base\SourceInterface;
use verbb\metrix\controllers\AuthController;
use verbb\metrix\controllers\SourcesController;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\GoogleAnalytics;
use yii\base\Model;

// After a refused save, the buttons on a source's page must still act on that source. Runs the real save, edit and
// disconnect actions, with the page's own button values. The logins are made up and no provider is contacted.

beforeEach(function() {
    $this->buttonsTransaction = Craft::$app->getDb()->beginTransaction();
    $this->originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $this->buttonsSources = new Sources());
    $suffix = bin2hex(random_bytes(4));

    // Adds an enabled Google Analytics source, with a login stored the way the OAuth callback stores it.
    $add = function(string $name) use ($suffix): SourceInterface {
        $source = $this->buttonsSources->createSource([
            'type' => GoogleAnalytics::class,
            'name' => "$name $suffix",
            'handle' => 'buttons' . $name . $suffix,
            'enabled' => true,
            'settings' => ['clientId' => 'fixture-id', 'clientSecret' => 'fixture-secret', 'accountId' => 'accounts/1', 'propertyId' => 'properties/1'],
        ]);
        expect($this->buttonsSources->saveSource($source))->toBeTrue(json_encode($source->getErrors()));
        Auth::getInstance()->getTokens()->upsertToken(new Token([
            'ownerHandle' => 'metrix',
            'providerType' => GoogleAnalytics::class,
            'tokenType' => Token::TOKEN_TYPE_OAUTH2,
            'reference' => (string)$source->id,
            'accessToken' => 'fixture-access-' . $source->id,
            'refreshToken' => 'fixture-refresh-' . $source->id,
            'expires' => (string)(time() + 3600),
        ]));

        return $source;
    };
    $this->otherSource = $add('Other');
    $this->editedSource = $add('Mine');
    AdminUser::login();
});

afterEach(function() {
    $this->buttonsTransaction->rollBack();
    Metrix::$plugin->set('sources', $this->originalSources);
    AdminUser::logout();
});

function sourceHasLogin(SourceInterface $source): bool
{
    return (new Query())->from('{{%auth_oauth_tokens}}')->where(['ownerHandle' => 'metrix', 'reference' => (string)$source->id])->exists();
}

function sourceEditController(): SourcesController
{
    return new class('sources', Metrix::$plugin) extends SourcesController {
        public ?SourceInterface $refused = null;
        public array $variables = [];

        // Craft passes the refused source to `actionEdit()` through the route, which needs a full web request.
        public function asModelFailure(Model|ModelInterface $model, ?string $message = null, ?string $modelName = null, array $data = [], array $routeParams = []): ?\yii\web\Response
        {
            $this->refused = $model;

            return null;
        }

        public function renderTemplate(string $template, array $variables = [], ?string $templateMode = null): \yii\web\Response
        {
            $this->variables = $variables;

            return new WebResponse();
        }
    };
}

// Posts the edit form for a source, and returns the refused source.
function refuseSourceSave(SourceInterface $source, string $name, string $handle): SourceInterface
{
    CpRequestContext::activate('metrix/sources/' . $source->handle);
    Craft::$app->getRequest()->setBodyParams([
        'sourceId' => $source->id,
        'type' => GoogleAnalytics::class,
        'name' => $name,
        'handle' => $handle,
        'enabled' => '1',
        'types' => [GoogleAnalytics::class => ['clientId' => 'fixture-id', 'clientSecret' => 'fixture-secret', 'accountId' => 'accounts/1', 'propertyId' => 'properties/1']],
    ]);
    $controller = sourceEditController();
    $controller->actionSave();
    expect($controller->refused)->toBeInstanceOf(GoogleAnalytics::class)
        ->and(Metrix::$plugin->getSources()->getStoredSourceById($source->id)->handle)->toBe($source->handle);

    return $controller->refused;
}

// Draws a source's edit page without the CP layout, which needs a full web request.
function sourceEditPage(SourceInterface $source, ?SourceInterface $refused = null): string
{
    CpRequestContext::activate('metrix/sources/' . $source->handle, 'GET');
    $controller = sourceEditController();
    $controller->actionEdit($source->handle, $refused);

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
        return $view->renderTemplate('metrix/sources/_edit', $controller->variables + ['currentUser' => AdminUser::findAdmin()]);
    } finally {
        $twig->setLoader($loader);
        $view->setTemplateMode($templateMode);
        Craft::$app->set('session', $session);
    }
}

// The parameter the Connect and Disconnect buttons post, or null when the page has no button.
function sourceConnectParameter(string $html): ?array
{
    if (!preg_match('/<pk-connect-oauth\b[^>]*>/s', $html, $element)) {
        return null;
    }

    preg_match('/param-name="([^"]*)"/', $element[0], $name);
    preg_match('/param-value="([^"]*)"/', $element[0], $value);

    return [$name[1] => html_entity_decode($value[1])];
}

// Presses Disconnect on the page. Returns whether there was a button to press.
function pressSourceDisconnect(string $html): bool
{
    if (!$parameter = sourceConnectParameter($html)) {
        return false;
    }

    CpRequestContext::activate('actions/metrix/auth/disconnect');
    Craft::$app->set('response', Craft::createObject(WebResponse::class));
    Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
    Craft::$app->getRequest()->setBodyParams($parameter);
    (new AuthController('auth', Metrix::$plugin))->actionDisconnect();

    return true;
}

it('keeps the other source connected when its handle was refused here', function() {
    $refused = refuseSourceSave($this->editedSource, $this->editedSource->name, $this->otherSource->handle);
    expect($refused->getErrors('handle'))->not->toBeEmpty();
    $pressed = pressSourceDisconnect(sourceEditPage($this->editedSource, $refused));

    expect(sourceHasLogin($this->otherSource))->toBeTrue('The other source was disconnected')
        ->and(sourceHasLogin($this->editedSource))->toBe(!$pressed);
});

it('names this source in the Connect and Refresh buttons when a handle was refused', function() {
    $refused = refuseSourceSave($this->editedSource, $this->editedSource->name, $this->otherSource->handle);
    $html = sourceEditPage($this->editedSource, $refused);
    preg_match_all('/<button[^>]*data-refresh-settings="[^"]+"[^>]*data-source="([^"]*)"[^>]*data-source-class="([^"]*)"/s', $html, $buttons, PREG_SET_ORDER);
    $refresh = array_column(array_filter($buttons, fn($button) => html_entity_decode($button[2]) === GoogleAnalytics::class), 1);
    $own = [$this->editedSource->handle, (string)$this->editedSource->id];

    expect(array_diff(array_values(sourceConnectParameter($html) ?? []), $own))->toBe([])
        ->and(array_diff($refresh, $own))->toBe([]);
});

it('disconnects this source when an unused handle was refused for another reason', function() {
    // The name is taken, not the handle.
    $refused = refuseSourceSave($this->editedSource, $this->otherSource->name, $this->editedSource->handle . 'New');
    expect($refused->getErrors('handle'))->toBeEmpty();
    $pressed = pressSourceDisconnect(sourceEditPage($this->editedSource, $refused));

    expect(sourceHasLogin($this->editedSource))->toBe(!$pressed)
        ->and(sourceHasLogin($this->otherSource))->toBeTrue();
});

it('disconnects only this source from a page that was opened normally', function() {
    $html = sourceEditPage($this->editedSource);

    expect(sourceConnectParameter($html))->not->toBeNull()
        ->and($html)->toContain('data-refresh-settings="accountId"')
        ->and(pressSourceDisconnect($html))->toBeTrue()
        ->and(sourceHasLogin($this->editedSource))->toBeFalse()
        ->and(sourceHasLogin($this->otherSource))->toBeTrue();
});

it('disconnects only this source when a save was refused with its handle unchanged', function() {
    $refused = refuseSourceSave($this->editedSource, $this->otherSource->name, $this->editedSource->handle);
    $pressed = pressSourceDisconnect(sourceEditPage($this->editedSource, $refused));

    expect(sourceHasLogin($this->editedSource))->toBe(!$pressed)
        ->and(sourceHasLogin($this->otherSource))->toBeTrue();
});
