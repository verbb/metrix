<?php

declare(strict_types=1);

use craft\helpers\Cp;
use craft\models\Site;
use craft\services\Sites;
use Tests\Support\AdminUser;
use Tests\Support\CpRequestContext;
use Tests\Support\NonAdminUser;
use verbb\metrix\sources\GoogleAnalytics;

/**
 * Read the Google Analytics Redirect URI as a CP request on a multi-site, headless install would, for the given
 * viewer and `?site=` selection.
 */
function oauthRedirectUriFor(callable $login, ?string $siteHandle): string
{
    CpRequestContext::activate('metrix/sources/new', 'GET', true);
    Craft::$app->getRequest()->setQueryParams(array_filter(['site' => $siteHandle]));
    $login();

    // Craft caches the selected CP site and the editable sites for the whole process.
    (new ReflectionProperty(Cp::class, '_requestedSite'))->setValue(null, null);
    (new ReflectionProperty(Sites::class, '_editableSiteIds'))->setValue(Craft::$app->getSites(), null);

    return (new GoogleAnalytics(['name' => 'Redirect URI', 'handle' => 'redirectUri']))->getRedirectUri();
}

it('shows every user the same Redirect URI on a multi-site headless install', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    $originalSites = Craft::$app->getSites();
    $originalRequest = Craft::$app->getRequest();
    $originalResponse = Craft::$app->getResponse();
    $originalIdentity = Craft::$app->getUser()->getIdentity();
    $projectConfig = Craft::$app->getProjectConfig();
    $configVersion = Craft::$app->getInfo()->configVersion;
    $general = Craft::$app->getConfig()->getGeneral();
    $headlessMode = $general->headlessMode;
    Craft::$app->set('sites', $sites = new Sites());

    try {
        $site = new Site([
            'groupId' => $sites->getPrimarySite()->groupId,
            'name' => 'Redirect URI site', 'handle' => 'redirectUriSite',
            'language' => 'en-US', 'hasUrls' => true, 'baseUrl' => 'https://example.test/fr/',
        ]);
        expect($sites->saveSite($site))->toBeTrue()
            ->and(Craft::$app->getIsMultiSite(true))->toBeTrue();

        $general->headlessMode = true;

        $uris = [
            'admin' => oauthRedirectUriFor(fn() => AdminUser::login(), null),
            'admin with another site selected' => oauthRedirectUriFor(fn() => AdminUser::login(), 'redirectUriSite'),
            'user without site permissions' => oauthRedirectUriFor(fn() => NonAdminUser::login(), null),
        ];

        expect($uris['admin'])->toContain('metrix/auth/callback')
            ->not->toContain('site=')
            ->and(array_unique($uris))->toHaveCount(1);
    } finally {
        $general->headlessMode = $headlessMode;
        (new ReflectionProperty(Cp::class, '_requestedSite'))->setValue(null, null);
        Craft::$app->getUser()->setIdentity($originalIdentity);
        Craft::$app->set('request', $originalRequest);
        Craft::$app->set('response', $originalResponse);

        // Complete the request-level config write inside the transaction to release its mutex.
        $projectConfig->saveModifiedConfigData();
        $transaction->rollBack();
        $projectConfig->reset();
        Craft::$app->getInfo()->configVersion = $configVersion;
        Craft::$app->set('sites', $originalSites);
        Craft::$app->getIsMultiSite(true);
    }
});
