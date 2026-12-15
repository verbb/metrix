<?php

declare(strict_types=1);

use craft\models\Site;
use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\models\AnalyticsScope;
use verbb\metrix\periods\Last7Days;
use verbb\metrix\sources\Matomo;
use verbb\metrix\widgets\Counter;

function matomoHostnameScopeSegment(AnalyticsScope $scope): ?string
{
    $source = new Matomo(['apiUrl' => 'https://analytics.example.test', 'apiToken' => 'fixture', 'siteId' => '1']);
    $history = [];
    ProviderHttp::mock($source, [['nb_visits' => 12]], $history);
    $data = $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Last7Days::class, 'metric' => 'nb_visits', 'scope' => $scope]));
    parse_str((string)$history[0]['request']->getBody(), $query);

    expect($data)->toBe(['total' => 12]);

    return $query['segment'] ?? null;
}

it('filters a Matomo hostname scope on the start of the page URL', function(string $hostname, string $match, string $segment) {
    $scope = new AnalyticsScope(['mode' => AnalyticsScope::MODE_HOSTNAME, 'hostname' => $hostname, 'match' => $match]);

    expect(matomoHostnameScopeSegment($scope))->toBe($segment);
})->with([
    'exact' => ['fr.example.com', AnalyticsScope::MATCH_EXACT, 'pageUrl=^fr.example.com/'],
    'begins with' => ['fr.example', AnalyticsScope::MATCH_BEGINS_WITH, 'pageUrl=^fr.example'],
    'contains' => ['example', AnalyticsScope::MATCH_CONTAINS, 'pageUrl=@example'],
    // Matomo stores `https://www.example.com/…` as `example.com/…`.
    'www host' => ['www.example.com', AnalyticsScope::MATCH_EXACT, 'pageUrl=^example.com/'],
]);

it('filters a Matomo Craft site scope on another domain by its host', function() {
    $scope = new class(['mode' => AnalyticsScope::MODE_CRAFT_SITE, 'craftSiteId' => 999999]) extends AnalyticsScope {
        public function getCraftSite(): ?Site
        {
            // Unsaved, so nothing is written.
            return new Site(['id' => 999999, 'name' => 'French', 'handle' => 'matomoHostFr', 'language' => 'fr', 'hasUrls' => true, 'baseUrl' => 'https://fr.example-other.test/']);
        }
    };

    expect(matomoHostnameScopeSegment($scope))->toBe('pageUrl=^fr.example-other.test/');
});
