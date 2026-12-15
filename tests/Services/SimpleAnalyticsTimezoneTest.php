<?php

declare(strict_types=1);

use craft\db\Query;
use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Today;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\widgets\Counter;

function simpleAnalyticsWithCraftTimeZone(string $timeZone, callable $callback): void
{
    $original = Craft::$app->getTimeZone();
    Craft::$app->setTimeZone($timeZone);

    try {
        $callback();
    } finally {
        Craft::$app->setTimeZone($original);
    }
}

it('starts a new Simple Analytics source on the Craft time zone and sends it', function() {
    simpleAnalyticsWithCraftTimeZone('Australia/Sydney', function() {
        $blank = Craft::createObject(SimpleAnalytics::class);
        $source = new SimpleAnalytics(['hostname' => 'fixture.invalid']);
        $history = [];
        ProviderHttp::mock($source, [['ok' => true, 'pageviews' => 1]], $history);
        $source->fetchData(new WidgetData(['widget' => new Counter(), 'period' => Today::class, 'metric' => 'pageviews']));
        parse_str($history[0]['request']->getUri()->getQuery(), $query);

        expect($blank->timezone)->toBe('Australia/Sydney')
            ->and($source->getSettings()['timezone'])->toBe('Australia/Sydney')
            ->and($query['timezone'])->toBe('Australia/Sydney');
    });
});

it('keeps the time zone posted for a new Simple Analytics source', function() {
    simpleAnalyticsWithCraftTimeZone('Australia/Sydney', function() {
        $source = (new Sources())->createSource([
            'id' => null,
            'type' => SimpleAnalytics::class,
            'name' => 'New source',
            'handle' => 'newSimpleAnalytics',
            'settings' => ['hostname' => 'example.test', 'timezone' => 'UTC'],
        ]);

        expect($source->timezone)->toBe('UTC');
    });
});

it('keeps UTC on a saved Simple Analytics source when the Craft time zone differs', function() {
    simpleAnalyticsWithCraftTimeZone('Australia/Sydney', function() {
        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            $source = new SimpleAnalytics(['name' => 'Saved source', 'handle' => 'savedSimpleAnalytics', 'hostname' => 'example.test', 'timezone' => 'UTC']);
            expect((new Sources())->saveSource($source))->toBeTrue();

            $stored = (new Query())->select(['settings'])->from('{{%metrix_sources}}')->where(['id' => $source->id])->scalar();
            $loaded = (new Sources())->getSourceById($source->id);

            expect(json_decode($stored, true)['timezone'])->toBe('UTC')
                ->and($loaded)->toBeInstanceOf(SimpleAnalytics::class)
                ->and($loaded->timezone)->toBe('UTC')
                ->and($loaded->getTimezone())->toBe('UTC');
        } finally {
            $transaction->rollBack();
        }
    });
});

it('keeps the UTC default for a saved Simple Analytics source with no stored time zone', function() {
    simpleAnalyticsWithCraftTimeZone('Australia/Sydney', function() {
        $source = (new Sources())->createSource([
            'id' => 12,
            'type' => SimpleAnalytics::class,
            'name' => 'Saved source',
            'handle' => 'savedSimpleAnalytics',
            'settings' => json_encode(['hostname' => 'example.test']),
        ], false);

        expect($source->timezone)->toBe('UTC');
    });
});

it('keeps a UTC time zone set in the Metrix config file', function() {
    simpleAnalyticsWithCraftTimeZone('Australia/Sydney', function() {
        $sources = new Sources();
        $overrides = new ReflectionProperty(Sources::class, '_overrides');
        $overrides->setValue($sources, ['sources' => ['configuredSimpleAnalytics' => ['timezone' => 'UTC']]]);

        $source = $sources->createSource([
            'type' => SimpleAnalytics::class,
            'name' => 'Configured source',
            'handle' => 'configuredSimpleAnalytics',
            'settings' => ['hostname' => 'example.test'],
        ]);

        expect($source->timezone)->toBe('UTC');
    });
});
