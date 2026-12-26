<?php

declare(strict_types=1);

use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\AllTime;
use verbb\metrix\sources\GoogleAnalytics;
use verbb\metrix\widgets\Counter;

it('reports the whole Google Analytics history for any period without dates', function(string $period) {
    $source = new class extends GoogleAnalytics {
        public array $reports = [];

        public function request(string $method = 'GET', string $uri = '', array $options = [])
        {
            if (!str_ends_with($uri, ':runReport')) {
                return ['createTime' => '2024-02-03T00:00:00Z'];
            }

            $this->reports[] = $options['json'];

            return ['rows' => [['metricValues' => [['value' => '12']]]]];
        }
    };
    $data = $source->fetchData(new WidgetData(['widget' => new Counter(), 'metric' => 'activeUsers', 'period' => $period]));

    expect($data)->toEqual(['total' => 12])
        ->and($source->reports)->toHaveCount(1)
        ->and($source->reports[0]['dateRanges'])->toBe([['startDate' => '2024-02-03', 'endDate' => date('Y-m-d')]]);
})->with([
    'All Time' => [AllTime::class],
    'a custom period' => [(new class extends AllTime {})::class],
]);
