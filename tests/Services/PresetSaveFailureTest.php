<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\controllers\PresetsController;
use verbb\metrix\models\Preset;
use verbb\metrix\widgets\Counter;

use craft\web\View;

// The name and handle errors are on the Preset tab, and a refused save comes back on the tab it was sent from.
beforeEach(function() {
    $this->failureSession = Craft::$app->get('session');
    $this->failureRouteParams = Craft::$app->getUrlManager()->getRouteParams();
    $this->failureController = Craft::$app->controller;
    $this->failureTransaction = Craft::$app->getDb()->beginTransaction();
    Craft::$app->set('session', new class() extends \yii\web\Session {
        public array $errors = [];

        public function setError(string $message, array $settings = []): void
        {
            $this->errors[] = $message;
        }
    });
    AdminUser::login();
});

afterEach(function() {
    $this->failureTransaction->rollBack();
    Craft::$app->controller = $this->failureController;
    Craft::$app->getUrlManager()->setRouteParams($this->failureRouteParams ?? [], false);
    Craft::$app->set('session', $this->failureSession);
});

it('says a preset wasn’t saved when its name or handle is refused', function(string $name, string $handle) {
    CpRequestContext::activate('metrix/settings/presets/new');
    Craft::$app->getRequest()->setBodyParams([
        'name' => $name,
        'handle' => $handle,
        'enabled' => '1',
        'widgets' => json_encode([['type' => Counter::class, 'canonicalMetric' => 'visitors', 'width' => 1]]),
    ]);

    $response = (new PresetsController('presets', Metrix::$plugin))->actionSave();
    $preset = Craft::$app->getUrlManager()->getRouteParams()['preset'] ?? null;

    // The form still gets the preset back, with its field errors and the widgets that were added.
    expect($response)->toBeNull()
        ->and(Craft::$app->getSession()->errors)->toBe(['Couldn’t save preset.'])
        ->and($preset)->toBeInstanceOf(Preset::class)
        ->and($preset->hasErrors())->toBeTrue()
        ->and($preset->getWidgets())->toHaveCount(1);
})->with([
    'blank name' => ['', ''],
    'name with no letters for a handle' => ['2027', ''],
]);

it('marks the Preset tab only when it has errors', function(bool $hasErrors) {
    CpRequestContext::activate('metrix/settings/presets/new', 'GET');
    // The template checks for an admin through the controller that renders it.
    Craft::$app->controller = new PresetsController('presets', Metrix::$plugin);
    $preset = new Preset(['name' => 'Tab errors', 'handle' => 'tabErrors']);

    if ($hasErrors) {
        $preset->addError('name', 'Refused.');
    }

    $view = Craft::$app->getView();
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $loader = $twig->getLoader();
    // Craft's layout needs a full web request, so only render its tabs.
    $twig->setLoader(new \Twig\Loader\ChainLoader([
        new \Twig\Loader\ArrayLoader(['preset-tabs-layout' => "{% include '_includes/tabs.twig' %}"]),
        $loader,
    ]));

    try {
        $html = $view->renderTemplate('metrix/settings/presets/_edit', [
            'parentLayout' => 'preset-tabs-layout',
            'preset' => $preset,
            'isNewPreset' => true,
            'baseUrl' => 'metrix/settings/presets',
            'continueEditingUrl' => 'metrix/settings/presets/edit/{id}',
            'hasSource' => false,
        ], View::TEMPLATE_MODE_CP);
    } finally {
        $twig->setLoader($loader);
        $view->setTemplateMode($templateMode);
    }

    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="utf-8">' . $html);
    $tabs = [];

    foreach ((new DOMXPath($document))->query('//a[@role="tab"]') as $tab) {
        $tabs[$tab->getAttribute('href')] = in_array('error', explode(' ', $tab->getAttribute('class')), true);
    }

    expect($tabs)->toBe(['#preset' => $hasErrors, '#widgets' => false]);
})->with(['refused' => [true], 'control, no errors' => [false]]);
