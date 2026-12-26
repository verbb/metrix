<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use craft\web\View as CraftView;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\DashboardController;
use verbb\metrix\controllers\SettingsController;
use verbb\metrix\models\View;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\periods\Today;
use verbb\metrix\services\Sources;
use verbb\metrix\services\Views;
use verbb\metrix\services\Widgets;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Line;

beforeEach(function() {
    $this->periodTransaction = Craft::$app->getDb()->beginTransaction();
    $this->periodServices = [];
    foreach (['sources' => Sources::class, 'views' => Views::class, 'widgets' => Widgets::class] as $key => $class) {
        $this->periodServices[$key] = Metrix::$plugin->get($key);
        Metrix::$plugin->set($key, new $class());
    }
    $suffix = bin2hex(random_bytes(5));
    $this->periodView = new View(['name' => 'Period ' . $suffix, 'handle' => 'period' . $suffix]);
    Metrix::$plugin->getViews()->saveView($this->periodView);
    $this->periodSource = new Plausible(['name' => 'Source ' . $suffix, 'handle' => 'source' . $suffix, 'apiKey' => 'fixture', 'siteId' => 'fixture.invalid']);
    Metrix::$plugin->getSources()->saveSource($this->periodSource);
    $this->originalDefaultWidgetConfig = Metrix::$plugin->getSettings()->defaultWidgetConfig;
});

afterEach(function() {
    $this->periodTransaction->rollBack();
    Metrix::$plugin->getSettings()->defaultWidgetConfig = $this->originalDefaultWidgetConfig;
    foreach ($this->periodServices as $key => $service) {
        Metrix::$plugin->set($key, $service);
    }
    AdminUser::logout();
});

it('shows the default widget period setting only while inheritance is off', function(array $config, bool $inheritPeriod) {
    AdminUser::login();
    CpRequestContext::activate('metrix/settings/widgets', 'GET');
    $view = Craft::$app->getView();
    $controller = Craft::$app->controller;
    // `{% requireAdmin %}` runs through the current controller.
    Craft::$app->controller = new SettingsController('settings', Metrix::$plugin);
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(CraftView::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $loader = $twig->getLoader();
    // Render the settings fields without the surrounding CP layout.
    $twig->setLoader(new \Twig\Loader\ChainLoader([
        new \Twig\Loader\ArrayLoader(['metrix/_layouts/settings' => '{% block settingsContent %}{% endblock %}']),
        $loader,
    ]));
    $settings = Metrix::$plugin->getSettings();
    $settings->defaultWidgetConfig = ['type' => Line::class, 'width' => 1] + $config;

    try {
        $html = $view->renderTemplate('metrix/settings/widgets', ['settings' => $settings]);
    } finally {
        Craft::$app->controller = $controller;
        $twig->setLoader($loader);
        $view->setTemplateMode($templateMode);
    }

    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $lightswitch = $xpath->query('//button[@id="defaultWidgetConfig-inheritPeriod"]')->item(0);
    $wrapper = $xpath->query('//div[@id="default-widget-period"]')->item(0);

    // The page has to describe what new widgets do.
    expect($settings->getNewWidgetConfig()['inheritPeriod'])->toBe($inheritPeriod);

    // Craft's field toggle hides a reverse target while the lightswitch is on and shows it while off.
    expect($lightswitch)->not->toBeNull()
        ->and($lightswitch->hasAttribute('data-target'))->toBeFalse()
        ->and($lightswitch->getAttribute('data-reverse-target'))->toBe('#default-widget-period')
        ->and($lightswitch->getAttribute('aria-checked'))->toBe($inheritPeriod ? 'true' : 'false')
        ->and($wrapper)->not->toBeNull()
        ->and(in_array('hidden', explode(' ', $wrapper->getAttribute('class')), true))->toBe($inheritPeriod);
})->with([
    'inheriting' => [['inheritPeriod' => true, 'period' => Today::class], true],
    'own period' => [['inheritPeriod' => false, 'period' => Today::class], false],
    'saved before inheritPeriod existed' => [['period' => Today::class], false],
    'neither set' => [[], true],
]);

it('ignores the stored default period while new widgets inherit the dashboard period', function(string $inheritPeriod, string $period, bool $inherits) {
    // Values as the Widgets settings page posts them, including the period select hidden while inheriting.
    Metrix::$plugin->getSettings()->defaultWidgetConfig = [
        'type' => Line::class,
        'inheritPeriod' => $inheritPeriod,
        'period' => Today::class,
        'width' => '1',
    ];

    $widget = Metrix::$plugin->getSettings()->getNewWidgetConfig();

    expect($widget['inheritPeriod'])->toBe($inherits)
        ->and($widget['period'])->toBe($period);
})->with([
    'inheriting' => ['1', Last30Days::class, true],
    'own period' => ['', Today::class, false],
]);

it('saves an inheriting widget without a period so it falls back to Last 30 Days', function(bool $inheritPeriod, ?string $storedPeriod, string $resolvedPeriod) {
    AdminUser::login();
    CpRequestContext::activate('actions/metrix/dashboard/save-widget', 'POST');
    Craft::$app->getRequest()->getHeaders()->set('Accept', 'application/json');
    // The New widget dialog posts the period it was seeded with alongside the inheritance flag.
    Craft::$app->getRequest()->setBodyParams(['widget' => [
        'type' => Line::class,
        'view' => $this->periodView->handle,
        'source' => $this->periodSource->handle,
        'metric' => 'pageviews',
        'period' => Today::class,
        'inheritPeriod' => $inheritPeriod,
        'width' => '1',
    ]]);
    $controller = new DashboardController('dashboard', Metrix::$plugin);
    $controller->enableCsrfValidation = false;
    $response = $controller->runAction('save-widget');

    expect($response->data['inheritPeriod'])->toBe($inheritPeriod)
        ->and($response->data['period'])->toBe($resolvedPeriod);

    $saved = Metrix::$plugin->getWidgets()->getWidgetById($response->data['id']);

    expect($saved->period)->toBe($storedPeriod)
        ->and($saved->getResolvedPeriod())->toBe($resolvedPeriod);
})->with([
    'inheriting' => [true, null, Last30Days::class],
    'own period' => [false, Today::class, Today::class],
]);
