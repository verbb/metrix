<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use Tests\Support\ProviderHttp;
use verbb\metrix\sources\Umami;

/** Connects an Umami source to the given answers, and returns the paths it asked for. */
function umamiConnectionPaths(array $responses): array
{
    $source = new Umami(['baseUrl' => 'https://analytics.example.com/', 'apiKey' => 'fixture', 'websiteId' => 'test']);
    $history = [];
    ProviderHttp::mock($source, $responses, $history);

    expect($source->fetchConnection())->toBeTrue();

    return array_map(fn(array $entry) => $entry['request']->getUri()->getPath(), $history);
}

dataset('empty Umami stats', [
    '3.0.0' => [['pageviews' => null, 'visitors' => 0, 'visits' => 0, 'bounces' => null, 'totaltime' => null]],
    '3.5.1' => [['pageviews' => 0, 'visitors' => 0, 'visits' => 0, 'bounces' => 0, 'totaltime' => 0]],
]);

it('doesn’t connect to an Umami website that doesn’t exist', function(array $stats) {
    expect(fn() => umamiConnectionPaths([$stats, null, null, null]))
        ->toThrow(Exception::class, 'Umami doesn’t have a website with this Website ID.');
})->with('empty Umami stats');

it('connects to an Umami website, Link or Pixel with no traffic', function(array $lookups, array $paths) {
    $stats = ['pageviews' => 0, 'visitors' => 0, 'visits' => 0, 'bounces' => 0, 'totaltime' => 0];

    expect(umamiConnectionPaths([$stats, ...$lookups]))->toBe(['/api/websites/test/stats', ...$paths]);
})->with([
    'website' => [[['id' => 'test']], ['/api/websites/test']],
    'link' => [[null, ['id' => 'test']], ['/api/websites/test', '/api/links/test']],
    'pixel' => [[null, null, ['id' => 'test']], ['/api/websites/test', '/api/links/test', '/api/pixels/test']],
    'pixel, for an account that can’t look up links' => [[null, new Response(401)], ['/api/websites/test', '/api/links/test']],
]);

it('only looks up the Umami website when it has no traffic', function() {
    expect(umamiConnectionPaths([['pageviews' => 5, 'visitors' => 2, 'visits' => 3, 'bounces' => 1, 'totaltime' => 60]]))->toBe(['/api/websites/test/stats']);
});
