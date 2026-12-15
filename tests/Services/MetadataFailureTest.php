<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tests\Support\ProviderHttp;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\sources\MixPanel;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Table;

beforeEach(function() {
    $this->metadataCacheKeys = [];
});

afterEach(function() {
    foreach ($this->metadataCacheKeys as $key) {
        Craft::$app->getCache()->delete($key);
    }
});

it('sends a failing Mixpanel metadata lookup once per source instance and falls back to raw labels', function() {
    $projectId = 'metadata-failure-' . bin2hex(random_bytes(8));
    $this->metadataCacheKeys[] = 'metrix.mixPanel.metadata.' . $projectId;
    $source = new MixPanel(['name' => 'Mixpanel', 'projectId' => $projectId]);
    $history = [];
    ProviderHttp::mock($source, array_fill(0, 5, new Response(429, [], '{"error":"Query rate limit exceeded"}')), $history);

    $labels = [];

    foreach (['Signed up', 'Purchase', 'Signed up'] as $metric) {
        $widget = new Counter(['metric' => $metric]);
        $widget->setSource($source);
        $labels[] = $widget->getFrontEndData()['metricLabel'];
    }

    expect($labels)->toBe(['Signed up', 'Purchase', 'Signed up'])
        ->and($history)->toHaveCount(1)
        ->and(fn() => $source->fetchAvailableMetrics())->toThrow(Exception::class, 'Query rate limit exceeded')
        ->and($history)->toHaveCount(1)
        ->and(Craft::$app->getCache()->get('metrix.mixPanel.metadata.' . $projectId))->toBeFalse();
});

it('looks up Mixpanel metadata again for a different project or the next request after a failure', function() {
    $projectId = 'metadata-failure-' . bin2hex(random_bytes(8));
    $otherProjectId = $projectId . '-other';
    $this->metadataCacheKeys[] = 'metrix.mixPanel.metadata.' . $projectId;
    $this->metadataCacheKeys[] = 'metrix.mixPanel.metadata.' . $otherProjectId;
    $source = new MixPanel(['name' => 'Mixpanel', 'projectId' => $projectId]);
    $history = [];
    ProviderHttp::mock($source, [new Response(503, [], '{"error":"Unavailable"}'), ['Purchase']], $history);

    expect(fn() => $source->fetchAvailableMetrics())->toThrow(Exception::class);

    $source->projectId = $otherProjectId;

    expect($source->fetchAvailableMetrics())->toBe([['label' => 'Purchase', 'value' => 'Purchase']])
        ->and($history)->toHaveCount(2);

    // A new source instance stands in for the next request, which retries the uncached failure.
    $nextRequest = new MixPanel(['name' => 'Mixpanel', 'projectId' => $projectId]);
    $nextHistory = [];
    ProviderHttp::mock($nextRequest, [['Signed up']], $nextHistory);

    expect($nextRequest->fetchAvailableMetrics())->toBe([['label' => 'Signed up', 'value' => 'Signed up']])
        ->and($nextHistory)->toHaveCount(1);
});

it('looks up Mixpanel metadata again on a long-lived source instance once the failure window has passed', function() {
    $projectId = 'metadata-failure-' . bin2hex(random_bytes(8));
    $this->metadataCacheKeys[] = 'metrix.mixPanel.metadata.' . $projectId;
    $source = new MixPanel(['name' => 'Mixpanel', 'projectId' => $projectId]);
    $history = [];
    ProviderHttp::mock($source, [new Response(429, [], '{"error":"Query rate limit exceeded"}'), ['Purchase', 'Signed up']], $history);

    expect(fn() => $source->fetchAvailableMetrics())->toThrow(Exception::class, 'Query rate limit exceeded')
        ->and(fn() => $source->fetchAvailableMetrics())->toThrow(Exception::class, 'Query rate limit exceeded')
        ->and($history)->toHaveCount(1);

    // Age the remembered failure past its window, as a later call in a `craft mcp/serve` session would see it.
    $failures = new ReflectionProperty(MixPanel::class, '_metadataFailures');
    $failures->setValue($source, array_map(fn($failure) => ['time' => $failure['time'] - 61] + $failure, $failures->getValue($source)));

    expect($source->fetchAvailableMetrics())->toBe([['label' => 'Purchase', 'value' => 'Purchase'], ['label' => 'Signed up', 'value' => 'Signed up']])
        ->and($history)->toHaveCount(2)
        ->and(Craft::$app->getCache()->get('metrix.mixPanel.metadata.' . $projectId))->toBe(['Purchase', 'Signed up']);
});

it('sends a failing Google Analytics metadata lookup once for both metric and dimension labels', function() {
    $source = new class extends GoogleAnalytics {
        public int $calls = 0;

        public function request(string $method = 'GET', string $uri = '', array $options = [])
        {
            $this->calls++;

            throw ClientException::create(new Request($method, $uri), new Response(429, [], '{"error":{"code":429,"status":"RESOURCE_EXHAUSTED"}}'));
        }
    };
    $source->name = 'Google Analytics';
    $source->propertyId = 'properties/metadata-failure-' . bin2hex(random_bytes(8));
    $this->metadataCacheKeys[] = 'metrix.googleAnalytics.metadata.' . $source->propertyId;
    $titles = [];

    foreach (range(1, 3) as $i) {
        $widget = new Table(['metric' => 'activeUsers', 'dimension' => 'pagePath']);
        $widget->setSource($source);
        $titles[] = $widget->getFrontEndData()['displayTitle'];
    }

    expect($titles)->toBe(array_fill(0, 3, 'pagePath - activeUsers'))
        ->and($source->calls)->toBe(1)
        ->and(fn() => $source->fetchAvailableDimensions())->toThrow(Exception::class)
        ->and($source->calls)->toBe(1);
});
