<?php

declare(strict_types=1);

use craft\db\Query;
use craft\helpers\App;
use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Today;
use verbb\metrix\services\Sources;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\widgets\Counter;

// Sets the site's time zone and the one the request runs in. Craft uses the signed-in user's own time zone for control
// panel requests when they've set one, and otherwise the site's.
function simpleAnalyticsWithCraftTimeZone(?string $timeZone, callable $callback, ?string $requestTimeZone = null): void
{
    $generalConfig = Craft::$app->getConfig()->getGeneral();
    $original = Craft::$app->getTimeZone();
    $originalSetting = $generalConfig->timezone;
    $generalConfig->timezone = $timeZone;
    Craft::$app->setTimeZone($requestTimeZone ?? $timeZone);

    try {
        $callback();
    } finally {
        $generalConfig->timezone = $originalSetting;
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

it('starts a new Simple Analytics source on the site’s time zone when its creator has their own', function() {
    simpleAnalyticsWithCraftTimeZone('America/New_York', function() {
        expect(Craft::createObject(SimpleAnalytics::class)->timezone)->toBe('America/New_York');
    }, 'Australia/Sydney');
});

it('reads the site’s time zone from the general settings when the config file has none', function() {
    $siteTimeZone = App::parseEnv(Craft::$app->getProjectConfig()->get('system.timeZone'));
    $creatorTimeZone = $siteTimeZone === 'Australia/Sydney' ? 'America/New_York' : 'Australia/Sydney';
    expect($siteTimeZone)->not->toBeEmpty();

    simpleAnalyticsWithCraftTimeZone(null, function() use ($siteTimeZone) {
        expect(Craft::createObject(SimpleAnalytics::class)->timezone)->toBe($siteTimeZone);
    }, $creatorTimeZone);
});

it('reads a site time zone held in an environment variable', function() {
    putenv('METRIX_TEST_TIME_ZONE=America/New_York');

    try {
        simpleAnalyticsWithCraftTimeZone('$METRIX_TEST_TIME_ZONE', function() {
            expect(Craft::createObject(SimpleAnalytics::class)->timezone)->toBe('America/New_York');
        }, 'Australia/Sydney');
    } finally {
        putenv('METRIX_TEST_TIME_ZONE');
    }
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
