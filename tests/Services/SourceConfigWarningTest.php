<?php

declare(strict_types=1);

use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use craft\helpers\FileHelper;
use craft\web\View;
use verbb\metrix\Metrix;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Cloudflare;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\sources\Umami;

// Renders each provider's settings with its values set under `sources.<handle>` in a temporary config/metrix.php. The
// sources are never saved or connected, so no provider request is made.

beforeEach(function() {
    $this->originalConfig = Craft::$app->getConfig();
    $this->originalSources = Metrix::$plugin->getSources();
    $this->templateMode = Craft::$app->getView()->getTemplateMode();
    $this->configDir = Craft::$app->getPath()->getTempPath() . '/metrix-config-' . bin2hex(random_bytes(6));
    FileHelper::createDirectory($this->configDir);

    // Returns the settings page's text with these settings overridden for the source.
    $this->settingsText = function(string $type, array $overrides): string {
        file_put_contents($this->configDir . '/metrix.php', '<?php return ' . var_export(['sources' => ['overridden' => $overrides]], true) . ';');
        $config = clone $this->originalConfig;
        $config->configDir = $this->configDir;
        Craft::$app->set('config', $config);
        Metrix::$plugin->set('sources', $sources = new Sources());

        AdminUser::login();
        CpRequestContext::activate('metrix/sources/overridden', 'GET');
        Craft::$app->getView()->setTemplateMode(View::TEMPLATE_MODE_CP);
        $source = $sources->createSource(['type' => $type, 'name' => 'Overridden', 'handle' => 'overridden', 'enabled' => false]);

        // The warning puts the setting's name in backticks, which Craft renders as code.
        return str_replace('`', '', html_entity_decode(strip_tags((string)$source->getSettingsHtml())));
    };
    $this->warned = fn(string $text, array $settings): array => array_values(array_filter(
        $settings,
        fn(string $setting) => str_contains($text, "overridden by the sources.overridden.$setting setting"),
    ));
});

afterEach(function() {
    Craft::$app->set('config', $this->originalConfig);
    Metrix::$plugin->set('sources', $this->originalSources);
    Craft::$app->getView()->setTemplateMode($this->templateMode);
    FileHelper::removeDirectory($this->configDir);
    AdminUser::logout();
});

it('warns on each source setting that config/metrix.php overrides', function(string $type, array $settings) {
    $text = ($this->settingsText)($type, array_fill_keys($settings, 'from-config'));

    expect(($this->warned)($text, $settings))->toBe($settings);
})->with([
    'Cloudflare' => [Cloudflare::class, ['apiToken']],
    'Fathom' => [Fathom::class, ['apiKey']],
    'GoatCounter' => [GoatCounter::class, ['siteUrl', 'apiKey']],
    'Matomo' => [Matomo::class, ['apiUrl', 'apiToken']],
    'Mixpanel' => [MixPanel::class, ['username', 'password', 'projectId']],
    'Pirsch' => [Pirsch::class, ['clientId', 'clientSecret', 'domainId']],
    'Plausible' => [Plausible::class, ['apiKey', 'siteId', 'baseUrl']],
    'Simple Analytics' => [SimpleAnalytics::class, ['hostname', 'apiKey', 'timezone']],
    'Umami' => [Umami::class, ['websiteId', 'baseUrl', 'apiKey', 'username', 'password']],
]);

it('warns on the provider selects', function(string $type) {
    $text = ($this->settingsText)($type, ['siteId' => 'from-config']);

    expect(($this->warned)($text, ['siteId']))->toBe(['siteId']);
})->with([
    'Matomo' => [Matomo::class],
    'Fathom' => [Fathom::class],
]);

it('shows no warning when nothing is overridden', function() {
    expect(($this->settingsText)(Plausible::class, []))->not->toContain('This is being overridden');
});

it('shows no warning on a new source, which has no handle yet', function() {
    ($this->settingsText)(Plausible::class, ['apiKey' => 'from-config']);
    $text = (string)Craft::createObject(Plausible::class)->getSettingsHtml();

    expect($text)->toContain('Enter your Plausible API Key here.')->not->toContain('This is being overridden');
});
