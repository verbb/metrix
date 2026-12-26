<?php

declare(strict_types=1);

use verbb\metrix\helpers\Canonical;
use verbb\metrix\sources\Cloudflare;
use verbb\metrix\sources\Fathom;
use verbb\metrix\sources\GoatCounter;
use verbb\metrix\sources\Matomo;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\sources\Plausible;
use verbb\metrix\sources\SimpleAnalytics;
use verbb\metrix\sources\Umami;
use verbb\metrix\widgets\Table;
use yii\i18n\MessageSource;

// Every `metrix` message is translated to itself with a "[de] " prefix, so a label without the prefix was never passed to
// Craft's translation. These lists are fixed in the source classes, so no provider request is made.

beforeEach(function() {
    $i18n = Craft::$app->getI18n();
    $this->originalMessages = $i18n->translations['metrix'];
    $i18n->translations['metrix'] = new class(['forceTranslation' => true]) extends MessageSource {
        protected function translateMessage($category, $message, $language)
        {
            return '[de] ' . $message;
        }
    };
    $this->untranslated = fn(array $options): array => array_values(array_filter(
        array_column($options, 'label'),
        fn(string $label) => !str_starts_with($label, '[de] '),
    ));
});

afterEach(function() {
    Craft::$app->getI18n()->translations['metrix'] = $this->originalMessages;
});

it('translates the names of a provider’s metrics and dimensions', function(string $type) {
    $source = new $type();

    expect(($this->untranslated)($source->fetchAvailableMetrics()))->toBe([])
        ->and(($this->untranslated)($source->fetchAvailableDimensions()))->toBe([]);
})->with([
    'Fathom' => [Fathom::class],
    'GoatCounter' => [GoatCounter::class],
    'Matomo' => [Matomo::class],
    'Pirsch' => [Pirsch::class],
    'Plausible' => [Plausible::class],
    'Simple Analytics' => [SimpleAnalytics::class],
    'Umami' => [Umami::class],
]);

it('translates the default title of a widget that uses a provider’s own metric and dimension', function() {
    $widget = new Table(['metric' => 'pageviews', 'dimension' => 'country']);
    $widget->setSource(new Umami());

    expect($widget->getDisplayTitle())->toBe('[de] Country - [de] Page Views');
});

it('translates Cloudflare’s own metrics and dimensions', function() {
    $source = new Cloudflare();

    expect(($this->untranslated)($source->fetchAvailableMetrics()))->toBe([])
        ->and(($this->untranslated)($source->fetchAvailableDimensions()))->toBe([]);
});

it('translates the default title of a widget that uses a Common metric and dimension', function() {
    $widget = new Table(['canonicalMetric' => 'pageviews', 'canonicalDimension' => 'country']);
    $widget->setSource(new Umami());

    expect($widget->getDisplayTitle())->toBe(Canonical::getDimensionLabel('country') . ' - ' . Canonical::getMetricLabel('pageviews'))
        ->and($widget->getDisplayTitle())->toStartWith('[de] ');
});

it('has every provider’s metric and dimension names in the translation file', function(string $type) {
    Craft::$app->getI18n()->translations['metrix'] = $this->originalMessages;
    $source = new $type();
    $messages = require dirname(__DIR__, 2) . '/src/translations/en/metrix.php';
    $labels = array_column([...$source->fetchAvailableMetrics(), ...$source->fetchAvailableDimensions()], 'label');

    expect($labels)->not->toBe([])
        ->and(array_values(array_diff($labels, array_keys($messages))))->toBe([]);
})->with([
    'Cloudflare' => [Cloudflare::class],
    'Fathom' => [Fathom::class],
    'GoatCounter' => [GoatCounter::class],
    'Matomo' => [Matomo::class],
    'Pirsch' => [Pirsch::class],
    'Plausible' => [Plausible::class],
    'Simple Analytics' => [SimpleAnalytics::class],
    'Umami' => [Umami::class],
]);
