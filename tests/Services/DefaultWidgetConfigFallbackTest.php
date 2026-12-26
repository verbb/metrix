<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use craft\web\View as CraftView;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\SettingsController;
use verbb\metrix\models\Settings;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\periods\Today;
use verbb\metrix\services\Sources;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;

beforeEach(function() {
    $this->originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', new class extends Sources {
        public function getAllConfiguredSources(): array
        {
            return [];
        }
    });

    // Craft creates the settings model, which runs init(), and only then sets the stored and config file values.
    $this->settingsFrom = function(array $config): Settings {
        $settings = new Settings();
        $settings->setAttributes($config, false);

        return $settings;
    };
});

afterEach(function() {
    Metrix::$plugin->set('sources', $this->originalSources);
    AdminUser::logout();
});

it('fills in the documented defaults for new widgets', function(array $config, array $expected) {
    $widget = ($this->settingsFrom)($config)->getNewWidgetConfig();

    expect(array_intersect_key($widget, $expected))->toEqual($expected);
})->with([
    'not set' => [[], ['type' => Line::class, 'inheritPeriod' => true, 'width' => '1']],
    'empty' => [['defaultWidgetConfig' => []], ['type' => Line::class, 'inheritPeriod' => true, 'width' => '1']],
    'width only' => [['defaultWidgetConfig' => ['width' => 2]], ['type' => Line::class, 'inheritPeriod' => true, 'width' => '2']],
    'type only' => [['defaultWidgetConfig' => ['type' => Counter::class]], ['type' => Counter::class, 'inheritPeriod' => true, 'width' => '1']],
    'inheriting turned off, no period' => [['defaultWidgetConfig' => ['inheritPeriod' => false]], ['type' => Line::class, 'inheritPeriod' => false, 'width' => '1']],
    'every key' => [['defaultWidgetConfig' => ['type' => Counter::class, 'inheritPeriod' => '1', 'period' => Today::class, 'width' => '3']], ['type' => Counter::class, 'inheritPeriod' => true, 'period' => Last30Days::class, 'width' => '3']],
]);

it('keeps a default period saved without inheritPeriod as the widget’s own period', function(array $config) {
    $widget = ($this->settingsFrom)(['defaultWidgetConfig' => $config])->getNewWidgetConfig();

    expect($widget['inheritPeriod'])->toBeFalse()
        ->and($widget['period'])->toBe(Today::class)
        ->and($widget['type'])->toBe(Line::class)
        ->and($widget['width'])->toBe('1');
})->with([
    'saved by 2.0' => [['type' => Line::class, 'period' => Today::class, 'width' => '1']],
    'period only' => [['period' => Today::class]],
]);

it('opens the Widgets settings page with strict Twig variables when defaults are missing', function(array $config, string $type, string $width) {
    AdminUser::login();
    CpRequestContext::activate('metrix/settings/widgets', 'GET');
    $view = Craft::$app->getView();
    $controller = Craft::$app->controller;
    // `{% requireAdmin %}` runs through the current controller.
    Craft::$app->controller = new SettingsController('settings', Metrix::$plugin);
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(CraftView::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $wasStrict = $twig->isStrictVariables();
    // Craft turns this on in dev mode.
    $twig->enableStrictVariables();
    $loader = $twig->getLoader();
    // Render the settings fields without the surrounding CP layout.
    $twig->setLoader(new \Twig\Loader\ChainLoader([
        new \Twig\Loader\ArrayLoader(['metrix/_layouts/settings' => '{% block settingsContent %}{% endblock %}']),
        $loader,
    ]));

    try {
        $html = $view->renderTemplate('metrix/settings/widgets', [
            'settings' => ($this->settingsFrom)(['defaultWidgetConfig' => $config]),
        ]);
    } finally {
        Craft::$app->controller = $controller;
        $twig->setLoader($loader);
        $wasStrict ? $twig->enableStrictVariables() : $twig->disableStrictVariables();
        $view->setTemplateMode($templateMode);
    }

    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $selected = fn(string $id) => $xpath->query('//select[@id="' . $id . '"]/option[@selected]')->item(0)?->getAttribute('value');

    expect($selected('defaultWidgetConfig-type'))->toBe($type)
        ->and($selected('defaultWidgetConfig-width'))->toBe($width);
})->with([
    'empty' => [[], Line::class, '1'],
    'width only' => [['width' => 2], Line::class, '2'],
    'type only' => [['type' => Counter::class], Counter::class, '1'],
]);
