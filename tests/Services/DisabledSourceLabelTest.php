<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Table;

// Building a dashboard looks up the names of each widget's metric and dimension. A source that's turned off mustn't be
// asked for them. Every client is a mock.

beforeEach(function() {
    $this->enableCache = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = true;
    $this->projectId = 'disabled-label-' . bin2hex(random_bytes(8));
    $this->mixpanel = function(bool $enabled, Response|array $answer, array &$history): MixPanel {
        $source = new MixPanel(['name' => 'Mixpanel', 'enabled' => $enabled, 'projectId' => $this->projectId]);
        ProviderHttp::mock($source, array_fill(0, 5, $answer), $history);

        return $source;
    };
    $this->googleAnalytics = function(bool $enabled): GoogleAnalytics {
        $source = new class extends GoogleAnalytics {
            public int $calls = 0;

            public function request(string $method = 'GET', string $uri = '', array $options = [])
            {
                $this->calls++;

                return ['metrics' => [['uiName' => 'Active users', 'apiName' => 'activeUsers']], 'dimensions' => [['uiName' => 'Page path', 'apiName' => 'pagePath']]];
            }
        };
        $source->name = 'Google Analytics';
        $source->propertyId = 'properties/' . $this->projectId;
        $source->enabled = $enabled;

        return $source;
    };
    $this->title = function(GoogleAnalytics $source): string {
        $widget = new Table(['metric' => 'activeUsers', 'dimension' => 'pagePath']);
        $widget->setSource($source);

        return $widget->getFrontEndData()['displayTitle'];
    };
});

afterEach(function() {
    Craft::$app->getCache()->delete('metrix.mixPanel.metadata.' . $this->projectId);
    Craft::$app->getCache()->delete('metrix.googleAnalytics.metadata.properties/' . $this->projectId);
    Metrix::$plugin->getSettings()->enableCache = $this->enableCache;
});

it('doesn’t ask a disabled Mixpanel source for its event names', function() {
    $history = [];
    $widget = new Counter(['metric' => 'Purchase']);
    $widget->setSource(($this->mixpanel)(false, new Response(401, [], '{"error":"Invalid service account credentials"}'), $history));
    $data = $widget->getFrontEndData();

    expect($data['metricLabel'])->toBe('Purchase')
        ->and($data['displayTitle'])->toBe('Purchase')
        ->and($history)->toBe([]);
});

it('only names a disabled Google Analytics source’s metrics from the cached list', function() {
    $disabled = ($this->googleAnalytics)(false);

    expect(($this->title)($disabled))->toBe('pagePath - activeUsers')
        ->and($disabled->calls)->toBe(0);

    $enabled = ($this->googleAnalytics)(true);

    expect(($this->title)($enabled))->toBe('Page path - Active users')
        ->and($enabled->calls)->toBe(1)
        ->and(($this->title)($disabled))->toBe('Page path - Active users')
        ->and($disabled->calls)->toBe(0);
});

it('doesn’t ask a disabled source for names while caching is off', function() {
    ($this->title)(($this->googleAnalytics)(true));
    Metrix::$plugin->getSettings()->enableCache = false;
    $disabled = ($this->googleAnalytics)(false);

    expect(($this->title)($disabled))->toBe('pagePath - activeUsers')
        ->and($disabled->calls)->toBe(0);
});

it('still names a disabled source’s metrics when the provider’s list is built in', function() {
    $history = [];
    $source = new Umami(['name' => 'Umami', 'enabled' => false, 'baseUrl' => 'https://api.umami.is/', 'apiKey' => 'fixture', 'websiteId' => 'test']);
    ProviderHttp::mock($source, [], $history);
    $widget = new Table(['metric' => 'pageviews', 'dimension' => 'country']);
    $widget->setSource($source);

    expect($widget->getDisplayTitle())->toBe('Country - Page Views')
        ->and($history)->toBe([]);
});

it('still lists a disabled source’s events in the widget settings', function() {
    $history = [];
    $source = ($this->mixpanel)(false, ['Purchase', 'Signed up'], $history);

    expect($source->getAvailableMetrics())->not->toBe([])
        ->and($history)->toHaveCount(1);
});
