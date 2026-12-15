<?php

declare(strict_types=1);

use craft\models\Site;
use craft\services\Sites;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\Matomo;

/**
 * Swap in a Sites service that only knows the given unsaved sites (the first is primary), so no
 * site or project config is written.
 */
function withScopeSites(array $sites, callable $callback): void
{
    $originalSites = Craft::$app->getSites();
    $service = new class extends Sites {
        public array $testSites = [];

        public function getPrimarySite(): Site
        {
            return $this->testSites[0];
        }

        public function getAllSites(?bool $withDisabled = null): array
        {
            return $this->testSites;
        }

        public function getSiteById(int $siteId, ?bool $withDisabled = null): ?Site
        {
            foreach ($this->testSites as $site) {
                if ($site->id === $siteId) {
                    return $site;
                }
            }

            return null;
        }
    };
    $service->testSites = $sites;
    Craft::$app->set('sites', $service);

    try {
        $callback();
    } finally {
        Craft::$app->set('sites', $originalSites);
    }
}

function scopeTestSite(int $id, string $handle, string $baseUrl): Site
{
    return new Site([
        'id' => $id, 'name' => ucfirst($handle), 'handle' => $handle,
        'language' => 'en-US', 'hasUrls' => true, 'baseUrl' => $baseUrl,
    ]);
}

it('scopes the primary site by hostname when other sites use other domains', function() {
    withScopeSites([
        scopeTestSite(9101, 'english', 'https://example.test/'),
        scopeTestSite(9102, 'french', 'https://fr.example-other.test/'),
    ], function() {
        $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 9101]);
        $google = [];
        (new GoogleAnalytics())->applyAnalyticsScope($google, $scope);
        $matomo = [];
        (new Matomo())->applyAnalyticsScope($matomo, $scope);

        expect($scope->isActive())->toBeTrue()
            ->and($scope->cacheKey())->toBe('scope:craftSite:example.test:exact')
            ->and($scope->getSummaryLabel())->toBe('Craft site: English')
            ->and($google['dimensionFilter'])->toBe([
                'filter' => ['fieldName' => 'hostName', 'stringFilter' => ['matchType' => 'EXACT', 'value' => 'example.test']],
            ])
            ->and($matomo['segment'])->toContain('example.test');
    });
});

it('does not scope the primary site by hostname when another site shares its host', function() {
    withScopeSites([
        scopeTestSite(9101, 'english', 'https://example.test/'),
        scopeTestSite(9102, 'german', 'https://example.test/de/'),
    ], function() {
        $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 9101]);

        // A hostname filter would include the German site's /de/ traffic.
        expect($scope->getResolvedHostname())->toBeNull()
            ->and((new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 9102]))->cacheKey())
            ->toBe('scope:craftSite:/de:begins_with');
    });
});

it('leaves the primary site unfiltered when a hostname filter separates nothing', function(array $otherSites) {
    withScopeSites([scopeTestSite(9101, 'english', 'https://example.test/'), ...$otherSites], function() {
        $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 9101]);

        expect($scope->isActive())->toBeFalse()
            ->and($scope->cacheKey())->toBe('scope:none')
            ->and($scope->getSummaryLabel())->toBeNull();
    });
})->with([
    // A single-site install has no other site's traffic to exclude.
    'single site' => [[]],
    // `@web/de/` resolves to `/de/` in console requests (e.g. the MCP server), so it may share the host.
    'other site with a host-less base URL' => [[
        scopeTestSite(9102, 'other', 'https://fr.example-other.test/'),
        scopeTestSite(9103, 'german', '/de/'),
    ]],
]);
