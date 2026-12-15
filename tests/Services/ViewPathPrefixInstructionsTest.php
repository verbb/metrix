<?php

declare(strict_types=1);

use craft\web\View as CraftView;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use verbb\metrix\Metrix;
use verbb\metrix\models\View;

it('tells Matomo users which match works for a path prefix on the View edit screen', function() {
    CpRequestContext::activate('metrix/views/new');
    $admin = AdminUser::login();

    $view = new View();

    $html = Craft::$app->getView()->renderTemplate('metrix/views/_edit', [
        'viewModel' => $view,
        'title' => 'New view',
        'analyticsScope' => $view->getAnalyticsScope(),
        'siteOptions' => [['label' => 'Select a site', 'value' => '']],
        'scopeModeOptions' => [['label' => 'Path prefix', 'value' => 'path']],
        'matchOptions' => [['label' => 'Contains', 'value' => 'contains']],
        // Twig keeps its globals for the whole run, so an earlier test may have set `currentUser` before anyone logged in.
        'currentUser' => $admin,
    ], CraftView::TEMPLATE_MODE_CP);

    preg_match('/<div id="analyticsScope-pathPrefix-instructions"[^>]*>(.*?)<\/div>/s', $html, $matches);

    expect($matches[1] ?? '')
        ->toContain('Matomo')
        ->toContain('<strong>Contains</strong>')
        ->toContain('<code>/fr/</code>');
});

it('has an English translation for the path prefix instructions', function() {
    $basePath = Metrix::$plugin->getBasePath();
    $template = file_get_contents($basePath . '/templates/views/_edit.html');
    $translations = require $basePath . '/translations/en/metrix.php';

    preg_match("/label: 'Path prefix'[^}]*?instructions: '([^']+)'/s", $template, $matches);

    expect($matches[1] ?? null)->not->toBeNull()
        ->and($translations)->toHaveKey($matches[1])
        ->and($matches[1])->toContain('Matomo');
});
