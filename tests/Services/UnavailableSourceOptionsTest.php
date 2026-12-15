<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\helpers\Options;
use verbb\metrix\models\Preset;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\Plausible;
use verbb\metrix\widgets\Table;

it('offers a widget’s disabled, unconfigured or missing source to its settings form without adding it to the source list', function() {
    $transaction = Craft::$app->getDb()->beginTransaction();
    $originalSources = Metrix::$plugin->getSources();
    Metrix::$plugin->set('sources', $sources = new Sources());

    try {
        $make = fn(string $name, string $handle, bool $enabled) => new Plausible(['name' => $name, 'handle' => $handle, 'enabled' => $enabled, 'apiKey' => 'fixture', 'siteId' => 'example.test']);

        foreach ([
            $make('Available site', 'availableSite', true),
            $make('Old site', 'oldSite', false),
            $unconfigured = $make('Unconfigured site', 'unconfiguredSite', true),
            $missing = $make('Removed provider', 'removedProvider', true),
        ] as $source) {
            expect($sources->saveSource($source))->toBeTrue();
        }

        $db = Craft::$app->getDb()->createCommand();
        $db->update('{{%metrix_sources}}', ['settings' => '{"siteId":"example.test"}'], ['id' => $unconfigured->id])->execute();
        $db->update('{{%metrix_sources}}', ['type' => 'modules\\unavailable\\Provider'], ['id' => $missing->id])->execute();
        Metrix::$plugin->set('sources', new Sources());

        $configured = array_column(Options::getSourceOptions(), 'value');
        $unavailableOptions = array_column(Options::getUnavailableSourceOptions(), null, 'value');
        $unavailable = array_column($unavailableOptions, 'label', 'value');

        expect($configured)->toContain('availableSite')
            ->not->toContain('oldSite')
            ->not->toContain('unconfiguredSite')
            ->not->toContain('removedProvider')
            ->and($unavailable)->not->toHaveKey('availableSite')
            ->and($unavailable['oldSite'] ?? null)->toBe('Old site (disabled)')
            ->and($unavailable['unconfiguredSite'] ?? null)->toBe('Unconfigured site (unavailable)')
            ->and($unavailable['removedProvider'] ?? null)->toBe('Removed provider (unavailable)')
            ->and($unavailableOptions['oldSite']['capabilities']['dimensions'] ?? null)->toBeTrue()
            ->and($unavailableOptions['removedProvider'])->not->toHaveKey('capabilities');

        // The preset editor gets the same list, alongside a widget still saved on the disabled source.
        $preset = new Preset(['widgets' => [
            ['type' => Table::class, 'source' => 'oldSite', 'canonicalMetric' => 'pageviews', 'canonicalDimension' => 'page'],
        ]]);
        $settings = $preset->getComponentSettings();

        expect($settings['widgets'][0]['source'])->toBe('oldSite')
            ->and(array_column($settings['unavailableSources'], 'value'))->toContain('oldSite');
    } finally {
        $transaction->rollBack();
        Metrix::$plugin->set('sources', $originalSources);
    }
});
