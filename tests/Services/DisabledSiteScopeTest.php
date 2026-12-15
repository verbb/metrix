<?php

declare(strict_types=1);

use craft\models\Site;
use craft\services\Sites;
use Tests\Support\CpRequestContext;
use verbb\metrix\base\WidgetDataInterface;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\models\View;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;

it('resolves a disabled scoped site in requests without a control panel session', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    $originalSites = Craft::$app->getSites();
    $originalRequest = Craft::$app->getRequest();
    $originalResponse = Craft::$app->getResponse();
    $projectConfig = Craft::$app->getProjectConfig();
    $configVersion = Craft::$app->getInfo()->configVersion;
    Craft::$app->set('sites', $sites = new Sites());

    try {
        $primary = $sites->getPrimarySite();
        $site = new Site([
            'groupId' => $primary->groupId,
            'name' => 'Disabled scope site', 'handle' => 'disabledScopeSite',
            'language' => 'en-US', 'hasUrls' => true, 'enabled' => false,
            'baseUrl' => rtrim((string)$primary->getBaseUrl(), '/') . '/fr/',
        ]);
        expect($sites->saveSite($site))->toBeTrue();

        // Craft's HTTP MCP server runs as a site request with sessions turned off, where Craft leaves disabled sites
        // out of lookups by default.
        CpRequestContext::activate('mcp', 'POST', false);
        expect($sites->getSiteById($site->id))->toBeNull();

        $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => $site->id]);
        expect($scope->getCraftSite()?->id)->toBe($site->id)
            ->and($scope->getSummaryLabel())->toBe('Craft site: Disabled scope site');

        $source = new class extends Plausible {
            public ?AnalyticsScope $requestedScope = null;

            public function fetchData(WidgetDataInterface $data): array
            {
                $this->requestedScope = $data->scope;

                return ['total' => 100];
            }
        };
        $source->handle = 'disabledSiteSource';
        $view = new View(['name' => 'Disabled site view', 'handle' => 'disabledSiteView']);
        $view->setAnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => $site->id]);
        $widget = new Counter(['metric' => 'visitors', 'period' => Last7Days::class]);
        $widget->setSource($source);
        $widget->setView($view);

        $widget->getWidgetData(null, true);
        expect($source->requestedScope?->getCraftSite()?->id)->toBe($site->id)
            ->and($source->requestedScope->getResolvedPathPrefix())->toBe('/fr');
    } finally {
        Craft::$app->set('request', $originalRequest);
        Craft::$app->set('response', $originalResponse);
        // Complete the request-level config write inside the transaction to release its mutex.
        $projectConfig->saveModifiedConfigData();
        $transaction->rollBack();
        $projectConfig->reset();
        Craft::$app->getInfo()->configVersion = $configVersion;
        Craft::$app->set('sites', $originalSites);
    }
});
