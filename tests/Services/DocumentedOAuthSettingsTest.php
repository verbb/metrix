<?php

declare(strict_types=1);

use craft\web\View;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use verbb\metrix\Metrix;

// Renders the OAuth source example from docs/developers/custom-sources.md with the settings template shown below it.

beforeEach(function() {
    $this->request = Craft::$app->getRequest();
    $this->response = Craft::$app->getResponse();
    $this->identity = Craft::$app->getUser()->getIdentity();
    CpRequestContext::activate('metrix/sources/new', 'GET');

    $this->render = function(): string {
        $docs = (string)file_get_contents(dirname(Metrix::$plugin->getBasePath()) . '/docs/developers/custom-sources.md');
        $class = 'metrixdocs\\oauthsettings\\MySourceProvider';

        if (!class_exists($class, false)) {
            preg_match('/^```php\n(<\?php\n.*?class MySourceProvider extends OAuthSource.*?)^```$/ms', $docs, $example);
            eval(str_replace(['<?php', 'namespace modules\\sitemodule;'], ['', 'namespace metrixdocs\\oauthsettings;'], $example[1] ?? ''));
        }

        preg_match('/^```twig\n(.*?)^```$/ms', $docs, $template);
        expect($template[1] ?? '')->not->toBe('');

        $source = new $class(['name' => 'Documented OAuth', 'handle' => 'documentedOauth']);
        $source->clientId = 'fixture-id';
        $source->clientSecret = 'fixture-secret';

        $view = Craft::$app->getView();
        $templateMode = $view->getTemplateMode();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);
        $twig = $view->getTwig();
        $loader = $twig->getLoader();
        $strict = $twig->isStrictVariables();
        $currentUser = $twig->getGlobals()['currentUser'] ?? null;
        $twig->setLoader(new ChainLoader([new ArrayLoader(['my-module/my-source/settings' => $template[1]]), $loader]));
        // Craft does this in dev mode, where a missing variable is an error.
        $twig->enableStrictVariables();
        $twig->addGlobal('currentUser', Craft::$app->getUser()->getIdentity());
        $view->startJsBuffer();

        try {
            $html = (string)$source->getSettingsHtml();
        } finally {
            // Craft's autosuggest fields put their name and value in the script that builds them.
            $js = (string)$view->clearJsBuffer(false);
            $strict ? $twig->enableStrictVariables() : $twig->disableStrictVariables();
            $twig->addGlobal('currentUser', $currentUser);
            $twig->setLoader($loader);
            $view->setTemplateMode($templateMode);
        }

        return $html . $js;
    };
});

afterEach(function() {
    Craft::$app->getUser()->setIdentity($this->identity);
    Craft::$app->set('request', $this->request);
    Craft::$app->set('response', $this->response);
});

it('shows the redirect URI and both credential fields to an admin', function() {
    AdminUser::login();

    expect(($this->render)())->toContain('metrix/auth/callback')
        ->toContain('clientId')
        ->toContain('clientSecret');
});

it('hides the credentials from someone who can’t manage them', function() {
    NonAdminUser::loginWithPermissions(['metrix-sources']);

    expect(($this->render)())->toContain('metrix/auth/callback')
        ->not->toContain('clientId')
        ->not->toContain('clientSecret')
        ->not->toContain('fixture-secret');
});
