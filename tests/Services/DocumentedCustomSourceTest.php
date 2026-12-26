<?php

declare(strict_types=1);

use verbb\metrix\Metrix;
use verbb\metrix\base\Source;
use verbb\metrix\periods\AllTime;
use verbb\metrix\periods\Last30Days;
use verbb\metrix\periods\Today;
use verbb\metrix\widgets\Counter;
use verbb\metrix\widgets\Line;

// Runs both examples from docs/developers/custom-sources.md. Only `request()` is replaced, so nothing is sent.

beforeEach(function() {
    $this->enableCache = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;

    $this->rows = function(string $base, string $widgetType, string $period): array {
        // Both examples have the same class name, so each gets its own namespace.
        $namespace = 'metrixdocs\\' . strtolower($base);
        $class = $namespace . '\\WholeDaySource';

        if (!class_exists($class, false)) {
            $docs = (string)file_get_contents(dirname(Metrix::$plugin->getBasePath()) . '/docs/developers/custom-sources.md');
            preg_match_all('/^```php\n(.*?)^```$/ms', $docs, $blocks);
            $examples = array_values(array_filter($blocks[1], fn(string $block) => str_contains($block, "class MySourceProvider extends $base")));
            expect($examples)->toHaveCount(1);
            eval(str_replace(['<?php', 'namespace modules\\sitemodule;'], ['', "namespace $namespace;"], $examples[0]));

            // Counts whole days, with 1,200 requests so far today and 2,400 yesterday.
            eval("namespace $namespace;" . <<<'PHP'
                class WholeDaySource extends MySourceProvider
                {
                    public function request(string $method = 'GET', string $uri = '', array $options = []): mixed
                    {
                        $rows = [
                            ['date' => date('Y-m-d', strtotime('yesterday')), 'requests' => 2400],
                            ['date' => date('Y-m-d'), 'requests' => 1200],
                        ];

                        return array_values(array_filter($rows, fn(array $row) => $row['date'] >= $options['json']['start_date'] && $row['date'] <= $options['json']['end_date']));
                    }
                }
                PHP);
        }

        /** @var Source $source */
        $source = new $class(['name' => 'Documented source', 'handle' => 'documentedSource']);
        $widget = new $widgetType(['period' => $period, 'inheritPeriod' => false, 'metric' => 'requests']);
        $widget->setSource($source);

        return $widget->getWidgetData()['rows'];
    };
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->enableCache;
});

it('loads All Time and dated periods with the documented sources', function(string $base) {
    expect(($this->rows)($base, Counter::class, AllTime::class)[0][0])->toBe(3600)
        ->and(($this->rows)($base, Line::class, AllTime::class))->not->toBe([])
        ->and(($this->rows)($base, Counter::class, Last30Days::class)[0][0])->toBeGreaterThan(0);
})->with(['OAuthSource', 'CredentialsSource']);

it('doesn’t compare today so far with the whole of yesterday', function(string $base) {
    expect(($this->rows)($base, Counter::class, Today::class))->toBe([[1200, null]]);
})->with(['OAuthSource', 'CredentialsSource']);
