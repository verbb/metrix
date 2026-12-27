<?php

declare(strict_types=1);

use craft\web\View;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\Metrix;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Cloudflare;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\sources\Umami;

// Environment variable suggestions are only for people who can manage credentials.

beforeEach(function() {
    $this->templateMode = Craft::$app->getView()->getTemplateMode();
    $this->originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', new Sources());
    $_SERVER['METRIX_SUGGESTED_TEXT'] = 'suggested-value-marker';
    $_SERVER['METRIX_SUGGESTED_SWITCH'] = 'true';

    $this->settingsHtml = function(string $type, array $permissions): string {
        NonAdminUser::loginWithPermissions($permissions);
        CpRequestContext::activate('metrix/sources/new', 'GET');
        Craft::$app->getView()->setTemplateMode(View::TEMPLATE_MODE_CP);

        // Craft puts text suggestions in the page's scripts, and the boolean options in the field.
        $view = Craft::$app->getView();
        $view->startJsBuffer();
        $html = (string)Craft::createObject($type)->getSettingsHtml();

        return $html . $view->clearJsBuffer(false);
    };
});

afterEach(function() {
    unset($_SERVER['METRIX_SUGGESTED_TEXT'], $_SERVER['METRIX_SUGGESTED_SWITCH']);
    Craft::$app->getView()->setTemplateMode($this->templateMode);
    Metrix::$plugin->set('sources', $this->originalSources);
});

it('only suggests environment variables to people who can manage credentials', function(string $type) {
    $delegated = ($this->settingsHtml)($type, ['metrix-sources']);
    $permitted = ($this->settingsHtml)($type, ['metrix-sources', Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION]);

    expect($delegated)->not->toBe('')
        ->not->toContain('METRIX_SUGGESTED')
        ->not->toContain('suggested-value-marker')
        ->and($permitted)->toContain('METRIX_SUGGESTED_TEXT')
        ->toContain('suggested-value-marker');
})->with([
    Cloudflare::class,
    Fathom::class,
    GoatCounter::class,
    GoogleAnalytics::class,
    Matomo::class,
    MixPanel::class,
    Pirsch::class,
    Plausible::class,
    SimpleAnalytics::class,
    Umami::class,
]);

it('keeps the Proxy Redirect URI options for people who can manage credentials', function() {
    expect(($this->settingsHtml)(GoogleAnalytics::class, ['metrix-sources', Metrix::MANAGE_SOURCE_CREDENTIALS_PERMISSION]))
        ->toContain('METRIX_SUGGESTED_SWITCH');
});
