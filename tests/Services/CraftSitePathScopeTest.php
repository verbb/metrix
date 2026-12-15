<?php

declare(strict_types=1);

use craft\models\Site;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\Plausible;

function craftSitePathScope(string $path): AnalyticsScope
{
    $scope = new class(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 999999]) extends AnalyticsScope {
        public ?Site $site = null;

        public function getCraftSite(): ?Site
        {
            return $this->site;
        }
    };

    // An unsaved site on the primary host, so the scope resolves to a path without writing anything.
    $primaryUrl = rtrim((string)Craft::$app->getSites()->getPrimarySite()->getBaseUrl(), '/');
    $scope->site = new Site([
        'id' => 999999, 'name' => 'Deutsch', 'handle' => 'pathScopeDe',
        'language' => 'de', 'hasUrls' => true, 'baseUrl' => $primaryUrl . $path,
    ]);

    return $scope;
}

it('limits a sub-path Craft site scope to whole path segments', function() {
    $scope = craftSitePathScope('/de/');
    $plausible = [];
    (new Plausible())->applyAnalyticsScope($plausible, $scope);
    $google = [];
    (new GoogleAnalytics())->applyAnalyticsScope($google, $scope);
    $matomo = [];
    (new Matomo())->applyAnalyticsScope($matomo, $scope);
    $regex = '/' . $plausible['filters'][0][2][0] . '/';
    // Matomo stores page URLs as `host/path` without `www.`.
    $url = preg_replace('/^www\./', '', strtolower((string)parse_url((string)Craft::$app->getSites()->getPrimarySite()->getBaseUrl(), PHP_URL_HOST))) . '/de';

    expect($scope->getResolvedPathPrefix())->toBe('/de')
        ->and($plausible['filters'])->toBe([['matches', 'event:page', ['^\\/de(\\/|$)']]])
        ->and(preg_match($regex, '/de'))->toBe(1)
        ->and(preg_match($regex, '/de/produkte'))->toBe(1)
        ->and(preg_match($regex, '/design'))->toBe(0)
        ->and($google['dimensionFilter'])->toBe(['orGroup' => ['expressions' => [
            ['filter' => ['fieldName' => 'pagePath', 'stringFilter' => ['matchType' => 'EXACT', 'value' => '/de']]],
            ['filter' => ['fieldName' => 'pagePath', 'stringFilter' => ['matchType' => 'BEGINS_WITH', 'value' => '/de/']]],
        ]]])
        ->and($matomo['segment'])->toBe("pageUrl=={$url},pageUrl=^{$url}/,pageUrl=^{$url}?");
});

it('keeps plain prefix matching for a manual path prefix', function() {
    $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_PATH, 'pathPrefix' => '/de', 'match' => AnalyticsScope::MATCH_BEGINS_WITH]);
    $plausible = [];
    (new Plausible())->applyAnalyticsScope($plausible, $scope);

    expect($scope->isPathSegmentMatch())->toBeFalse()
        ->and($plausible['filters'])->toBe([['matches', 'event:page', ['^\\/de']]]);
});
