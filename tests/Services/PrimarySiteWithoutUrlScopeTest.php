<?php

declare(strict_types=1);

use craft\models\Site;
use craft\services\Sites;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\sources\GoogleAnalytics;

/** Resolves each URL's Craft site scope beside a primary site. The sites are unsaved, so nothing is written. */
function scopesBesidePrimary(?string $primaryUrl, array $urls): array
{
    $sites = [new Site(['id' => 9601, 'name' => 'Primary', 'handle' => 'primary', 'language' => 'en-US', 'hasUrls' => $primaryUrl !== null, 'baseUrl' => $primaryUrl])];

    foreach ($urls as $index => $url) {
        $sites[] = new Site(['id' => 9602 + $index, 'name' => $url, 'handle' => 'site' . $index, 'language' => 'en-US', 'hasUrls' => true, 'baseUrl' => $url]);
    }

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
            return $this->testSites[$siteId - 9601] ?? null;
        }
    };
    $service->testSites = $sites;
    $original = Craft::$app->getSites();
    Craft::$app->set('sites', $service);

    try {
        $scopes = [];

        foreach ($urls as $index => $url) {
            $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 9602 + $index]);
            $google = [];
            (new GoogleAnalytics())->applyAnalyticsScope($google, $scope);
            $scopes[$url] = [$scope->getResolvedHostname(), $scope->getResolvedPathPrefix(), str_contains((string)json_encode($google), 'hostName')];
        }

        return $scopes;
    } finally {
        Craft::$app->set('sites', $original);
    }
}

it('filters sites on several domains by their own when the primary site has no URL', function() {
    $urls = ['https://com.example.test/', 'https://com.example.test/fr/', 'https://ch.example.test/', 'https://ch.example.test/fr/'];
    $expected = [
        'https://com.example.test/' => ['com.example.test', null, true],
        'https://com.example.test/fr/' => ['com.example.test', '/fr', true],
        'https://ch.example.test/' => ['ch.example.test', null, true],
        'https://ch.example.test/fr/' => ['ch.example.test', '/fr', true],
    ];

    expect(scopesBesidePrimary(null, $urls))->toBe($expected)
        // The same as beside a primary site on a domain of its own.
        ->and(scopesBesidePrimary('https://main.example.test/', $urls))->toBe($expected);
});

it('leaves the hostname out when the primary site has no URL and the other sites share one domain', function(array $urls, array $expected) {
    expect(scopesBesidePrimary(null, $urls))->toBe($expected);
})->with([
    'one site' => [['https://com.example.test/'], ['https://com.example.test/' => [null, null, false]]],
    'sites under paths' => [
        ['https://com.example.test/en/', 'https://com.example.test/fr/'],
        ['https://com.example.test/en/' => [null, '/en', false], 'https://com.example.test/fr/' => [null, '/fr', false]],
    ],
]);

it('still leaves out the hostname when a site’s host can’t be resolved', function(?string $primaryUrl, array $urls) {
    // `@web/` resolves to `/` in console requests, so that site may share the host.
    expect(scopesBesidePrimary($primaryUrl, $urls)['https://com.example.test/'])->toBe([null, null, false]);
})->with([
    'the primary site' => ['/', ['https://com.example.test/', 'https://com.example.test/fr/', 'https://ch.example.test/']],
    'another site beside a primary site with no URL' => [null, ['https://com.example.test/', 'https://ch.example.test/', '/de/']],
]);
