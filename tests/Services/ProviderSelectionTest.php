<?php

declare(strict_types=1);

use Tests\Support\CpRequestContext;
use craft\web\View;
use verbb\metrix\sources\Fathom;

it('preserves a saved provider choice while its option cache is unavailable', function(bool $connected) {
    CpRequestContext::activate('metrix/sources/test', 'GET');
    $source = new Fathom(['id' => 1, 'handle' => 'test', 'siteId' => 'SAVED-SITE']);
    $source->cache = ['_settingsKey' => $source->getCacheKey()];
    if ($connected) $source->cache['connection'] = Fathom::CONNECT_SUCCESS;
    $html = Craft::$app->getView()->renderString("{% import 'metrix/_macros' as custom %}{{ custom.providerSettingsField(source, {name: 'siteId', label: 'Site ID', instructions: 'Select a site.'}) }}", ['source' => $source], View::TEMPLATE_MODE_CP);
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    expect($xpath->query('//select[@name="siteId" and not(@disabled)]/option[@selected and @value="SAVED-SITE"]')->length)->toBe(1);
})->with([true, false]);

it('does not restore removed choices after a successful empty provider refresh', function() {
    CpRequestContext::activate('metrix/sources/test', 'GET');
    $source = new Fathom(['id' => 1, 'handle' => 'test', 'siteId' => 'REMOVED-SITE']);
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'connection' => Fathom::CONNECT_SUCCESS, 'siteId' => []];
    $html = Craft::$app->getView()->renderString("{% import 'metrix/_macros' as custom %}{{ custom.providerSettingsField(source, {name: 'siteId', label: 'Site ID', instructions: 'Select a site.'}) }}", ['source' => $source], View::TEMPLATE_MODE_CP);
    expect($html)->not->toContain('value="REMOVED-SITE"');
});

it('asks for a new choice when the provider’s list no longer has the saved one', function(string $siteId, array $options, array $values, ?string $selected) {
    CpRequestContext::activate('metrix/sources/test', 'GET');
    $source = new Fathom(['id' => 1, 'handle' => 'test', 'siteId' => $siteId]);
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'connection' => Fathom::CONNECT_SUCCESS, 'siteId' => $options];
    $html = Craft::$app->getView()->renderString("{% import 'metrix/_macros' as custom %}{{ custom.providerSettingsField(source, {name: 'siteId', label: 'Site ID', instructions: 'Select a site.'}) }}", ['source' => $source], View::TEMPLATE_MODE_CP);
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);

    expect(array_map(fn($option) => $option->getAttribute('value'), iterator_to_array($xpath->query('//select[@name="siteId"]/option'))))->toBe($values)
        // A browser submits the first option when none is selected.
        ->and($xpath->query('//select[@name="siteId"]/option[@selected]')->item(0)?->getAttribute('value'))->toBe($selected);
})->with([
    'removed' => ['AAAA', [['label' => 'Acme Blog', 'value' => 'BBBB']], ['', 'BBBB'], ''],
    'still listed' => ['AAAA', [['label' => 'Acme Blog', 'value' => 'BBBB'], ['label' => 'Acme Shop', 'value' => 'AAAA']], ['BBBB', 'AAAA'], 'AAAA'],
    'listed as a number' => ['12', [['label' => 'Acme Blog', 'value' => 7], ['label' => 'Acme Shop', 'value' => 12]], ['7', '12'], '12'],
    'nothing saved yet' => ['', [['label' => 'Acme Blog', 'value' => 'BBBB']], ['BBBB'], null],
]);

it('takes every list shape Craft’s select does', function(string $siteId, array $options, array $values, string $selected, bool $strict) {
    CpRequestContext::activate('metrix/sources/test', 'GET');
    $source = new Fathom(['id' => 1, 'handle' => 'test', 'siteId' => $siteId]);
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'connection' => Fathom::CONNECT_SUCCESS, 'siteId' => $options];
    $view = Craft::$app->getView();
    $templateMode = $view->getTemplateMode();
    $view->setTemplateMode(View::TEMPLATE_MODE_CP);
    $twig = $view->getTwig();
    $wasStrict = $twig->isStrictVariables();
    $strict ? $twig->enableStrictVariables() : $twig->disableStrictVariables();

    try {
        $html = $view->renderString("{% import 'metrix/_macros' as custom %}{{ custom.providerSettingsField(source, {name: 'siteId', label: 'Site ID', instructions: 'Select a site.'}) }}", ['source' => $source], View::TEMPLATE_MODE_CP);
    } finally {
        $wasStrict ? $twig->enableStrictVariables() : $twig->disableStrictVariables();
        $view->setTemplateMode($templateMode);
    }

    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);

    expect(array_map(fn($option) => $option->getAttribute('value'), iterator_to_array($xpath->query('//select[@name="siteId"]//option'))))->toBe($values)
        ->and($xpath->query('//select[@name="siteId"]//option[@selected]')->item(0)?->getAttribute('value'))->toBe($selected);
})->with([
    'values and labels, still listed' => ['AAAA', ['BBBB' => 'Acme Blog', 'AAAA' => 'Acme Shop'], ['BBBB', 'AAAA'], 'AAAA'],
    'values and labels, removed' => ['AAAA', ['BBBB' => 'Acme Blog'], ['', 'BBBB'], ''],
    'number values, still listed' => ['12', [7 => 'Acme Blog', 12 => 'Acme Shop'], ['7', '12'], '12'],
    'number values, removed' => ['9', [7 => 'Acme Blog', 12 => 'Acme Shop'], ['', '7', '12'], ''],
    'option groups, still listed' => ['AAAA', [['optgroup' => 'Sites'], ['label' => 'Acme Shop', 'value' => 'AAAA']], ['AAAA'], 'AAAA'],
    'option groups, removed' => ['AAAA', [['optgroup' => 'Sites'], ['label' => 'Acme Blog', 'value' => 'BBBB']], ['', 'BBBB'], ''],
])->with(['dev mode' => [true], 'dev mode off' => [false]]);
