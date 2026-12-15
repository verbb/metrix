<?php

declare(strict_types=1);

use craft\events\RegisterUrlRulesEvent;
use craft\web\Response;
use craft\web\UrlManager;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\DashboardController;
use yii\base\Event;
use yii\web\ForbiddenHttpException;

// The main Metrix nav item and breadcrumbs link to the bare `metrix` route. Users who were given Sources or
// Manage views without Dashboard should land on a page they can open there, not the dashboard's 403.

function sectionLandingController(): DashboardController
{
    $controller = new class('dashboard', Metrix::$plugin) extends DashboardController {
        public ?string $renderedTemplate = null;

        public function renderTemplate(string $template, array $variables = [], ?string $templateMode = null): \yii\web\Response
        {
            $this->renderedTemplate = $template;

            return new Response();
        }
    };
    $controller->enableCsrfValidation = false;

    return $controller;
}

it('routes the bare section URL through the landing action', function() {
    // CP routes only register on CP requests, and tests boot the plugin from the console.
    (fn() => $this->_registerCpRoutes())->call(Metrix::$plugin);
    $event = new RegisterUrlRulesEvent();
    Event::trigger(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, $event);

    expect($event->rules['metrix'])->toBe('metrix/dashboard/section')
        ->and($event->rules['metrix/dashboard'])->toBe('metrix/dashboard/index');
});

it('sends users without Dashboard to the first Metrix page they can open', function(array $permissions, string $expected) {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix', ...$permissions]);
    CpRequestContext::activate('metrix', 'GET');

    $response = sectionLandingController()->runAction('section');

    // Craft adds a `site` parameter when an earlier test has left more than one site loaded.
    expect($response->getStatusCode())->toBe(302)
        ->and($response->getHeaders()->get('Location'))->toMatch('~/' . $expected . '(&|$)~');
})->with([
    'sources only' => [['metrix-sources'], 'metrix/sources'],
    'sources with credentials' => [['metrix-sources', 'metrix-sources:credentials'], 'metrix/sources'],
    'manage views only' => [['metrix-views'], 'metrix/views'],
    'sources and manage views' => [['metrix-sources', 'metrix-views'], 'metrix/sources'],
]);

it('keeps the main nav item on the section so its pages stay highlighted', function() {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix', 'metrix-sources', 'metrix-views']);

    $nav = Metrix::$plugin->getCpNavItem();

    expect($nav['url'])->toBe('metrix')
        ->and(array_keys($nav['subnav']))->toBe(['sources', 'views']);
});

it('still opens the dashboard on the bare section URL for Dashboard users', function() {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix', 'metrix-dashboard', 'metrix-sources']);
    CpRequestContext::activate('metrix', 'GET');
    $view = Craft::$app->getView();
    $originalJs = $view->js;

    try {
        $controller = sectionLandingController();
        $controller->runAction('section');

        expect($controller->renderedTemplate)->toBe('metrix/dashboard');
    } finally {
        $view->js = $originalJs;
    }
});

it('keeps the dashboard permission check for the explicit dashboard URL', function() {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix', 'metrix-sources']);
    CpRequestContext::activate('metrix/dashboard', 'GET');

    expect(fn() => sectionLandingController()->runAction('index'))
        ->toThrow(ForbiddenHttpException::class, 'You do not have permission to access the dashboard.');
});

it('hides the section from users who can open no Metrix page', function() {
    NonAdminUser::loginWithPermissions(['accessPlugin-metrix']);
    CpRequestContext::activate('metrix', 'GET');

    expect(Metrix::$plugin->getCpNavItem())->toBeNull()
        ->and(fn() => sectionLandingController()->runAction('section'))
        ->toThrow(ForbiddenHttpException::class, 'You do not have permission to access the dashboard.');
});
