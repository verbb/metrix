<?php

declare(strict_types=1);

use craft\models\Site;
use craft\services\Sites;
use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Matomo;
use verbb\metrix\widgets\Counter;

/**
 * Swap in a Sites service that only knows the given unsaved sites (the first is primary), so no
 * site or project config is written.
 */
function withMatomoPathScopeSites(array $sites, callable $callback): void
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

it('adds the site host to a Matomo path filter for a Craft site under a sub-path', function(string $host, string $prefix) {
    withMatomoPathScopeSites([
        new Site(['id' => 9201, 'name' => 'English', 'handle' => 'english', 'language' => 'en-US', 'hasUrls' => true, 'baseUrl' => "https://$host/"]),
        new Site(['id' => 9202, 'name' => 'French', 'handle' => 'french', 'language' => 'fr', 'hasUrls' => true, 'baseUrl' => "https://$host/fr/"]),
    ], function() use ($prefix) {
        $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 9202]);
        $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
        $history = [];
        ProviderHttp::mock($source, [['nb_visits' => 12]], $history);
        $data = $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => 'nb_visits', 'scope' => $scope]));
        parse_str((string)$history[0]['request']->getBody(), $query);

        // Every `pageUrl` condition (one, or an OR group for path-segment matching) starts with the host.
        preg_match_all('/pageUrl(?:==|=\^)([^,;]+)/', $query['segment'] ?? '', $values);

        expect($scope->getResolvedPathPrefix())->toBe('/fr')
            ->and($query['segment'] ?? '')->toStartWith('pageUrl')
            ->and($data)->toBe(['total' => 12])
            ->and($values[1])->not->toBeEmpty();
        expect($values[1])->each->toStartWith($prefix);
    });
})->with([
    'host' => ['example.test', 'example.test/fr'],
    // Matomo stores `https://www.example.test/fr/…` as `example.test/fr/…`.
    'www host' => ['www.example.test', 'example.test/fr'],
]);
