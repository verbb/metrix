<?php

declare(strict_types=1);

use craft\models\Site;
use craft\services\Sites;
use verbb\metrix\base\WidgetData;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Counter;

/**
 * Resolve a Craft site scope for each base URL after the first, which is the primary site. The sites
 * are unsaved and listed through a stubbed Sites service, so nothing is written.
 */
function otherHostScopes(array $baseUrls): array
{
    $sites = [];

    foreach ($baseUrls as $index => $baseUrl) {
        $sites[] = new Site([
            'id' => 9501 + $index, 'name' => 'Site ' . $index, 'handle' => 'site' . $index,
            'language' => 'en-US', 'hasUrls' => true, 'baseUrl' => $baseUrl,
        ]);
    }

    $originalSites = Craft::$app->getSites();
    $service = new class extends Sites {
        public array $testSites = [];

        public function getPrimarySite(): Site
        {
            return $this->testSites[0];
        }

        public function getSiteById(int $siteId, ?bool $withDisabled = null): ?Site
        {
            return $this->testSites[$siteId - 9501] ?? null;
        }
    };
    $service->testSites = $sites;
    Craft::$app->set('sites', $service);

    try {
        return array_map(function(Site $site) {
            $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => $site->id]);
            $google = [];
            (new GoogleAnalytics())->applyAnalyticsScope($google, $scope);
            $matomo = [];
            (new Matomo())->applyAnalyticsScope($matomo, $scope);
            $plausible = [];
            (new Plausible())->applyAnalyticsScope($plausible, $scope);

            return [
                'hostname' => $scope->getResolvedHostname(),
                'path' => $scope->getResolvedPathPrefix(),
                'cacheKey' => (new WidgetData(['widget' => new Counter(), 'scope' => $scope]))->getCacheKey(),
                'google' => $google['dimensionFilter'] ?? null,
                'matomo' => $matomo['segment'] ?? null,
                'plausible' => $plausible['filters'] ?? null,
            ];
        }, array_slice($sites, 1));
    } finally {
        Craft::$app->set('sites', $originalSites);
    }
}

it('filters sites that share another domain by hostname and path', function() {
    [$german, $french] = otherHostScopes(['https://example.test/', 'https://example-ch.test/de/', 'https://example-ch.test/fr/']);

    expect($german['cacheKey'])->not->toBe($french['cacheKey']);

    foreach ([[$german, '/de', '/fr'], [$french, '/fr', '/de']] as [$site, $path, $siblingPath]) {
        expect($site['hostname'])->toBe('example-ch.test')
            ->and($site['path'])->toBe($path)
            ->and($site['google']['andGroup']['expressions'])->toHaveCount(2)
            ->and($site['google']['andGroup']['expressions'][0])->toBe([
                'filter' => ['fieldName' => 'hostName', 'stringFilter' => ['matchType' => 'EXACT', 'value' => 'example-ch.test']],
            ])
            ->and(json_encode($site['google']['andGroup']['expressions'][1], JSON_UNESCAPED_SLASHES))
            ->toContain('pagePath', $path)->not->toContain($siblingPath)
            ->and($site['matomo'])->toContain('example-ch.test', $path)->not->toContain($siblingPath)
            ->and(preg_match('/' . $site['plausible'][0][2][0] . '/', $path . '/page'))->toBe(1)
            ->and(preg_match('/' . $site['plausible'][0][2][0] . '/', $siblingPath . '/page'))->toBe(0);
    }
});

it('filters a site at the root of another domain by hostname alone', function() {
    [$site] = otherHostScopes(['https://example.test/', 'https://example-fr.test/']);

    expect($site['hostname'])->toBe('example-fr.test')
        ->and($site['path'])->toBeNull()
        ->and($site['google'])->toBe([
            'filter' => ['fieldName' => 'hostName', 'stringFilter' => ['matchType' => 'EXACT', 'value' => 'example-fr.test']],
        ])
        ->and($site['matomo'])->toContain('example-fr.test')->not->toContain(';')
        ->and($site['plausible'])->toBeNull();
});
