<?php

declare(strict_types=1);

use craft\helpers\Json;
use Tests\Support\ProviderHttp;
use verbb\metrix\Metrix;
use verbb\metrix\sources\Cloudflare;

/** Cloudflare `zones` pages (50 per page) for an account holding the given number of zones. */
function sourceOptionCacheZonePages(int $zones): array
{
    $pages = (int)ceil($zones / 50);

    return array_map(fn(int $page) => [
        'success' => true,
        'result' => array_map(fn(int $i) => [
            'name' => sprintf('client-%04d.example.com', $i),
            'id' => substr(hash('sha256', 'zone' . $i), 0, 32),
        ], range($page * 50, min($zones, ($page + 1) * 50) - 1)),
        'result_info' => ['total_pages' => $pages],
    ], range(0, $pages - 1));
}

it('caches a provider option list larger than a MySQL TEXT column', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();

    try {
        $source = new Cloudflare(['name' => 'Large account', 'handle' => 'largeAccount', 'apiToken' => 'fixture', 'enabled' => false]);
        expect(Metrix::$plugin->getSources()->saveSource($source, false))->toBeTrue();

        $history = [];
        ProviderHttp::mock($source, sourceOptionCacheZonePages(1200), $history);

        // 1,200 zones encode to well over the 65,535 bytes a TEXT column holds.
        expect($source->getSourceSettings('zoneId', false))->toHaveCount(1200)
            ->and(strlen(Json::encode($source->cache)))->toBeGreaterThan(65535);

        $reloaded = Metrix::$plugin->getSources()->getStoredSourceById((int)$source->id);

        expect($reloaded->getSourceSettings('zoneId'))->toHaveCount(1200);
    } finally {
        $transaction->rollBack();
    }
});
