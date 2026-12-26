<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tests\Support\ProviderHttp;
use verbb\metrix\base\WidgetData;
use verbb\metrix\Metrix;
use verbb\metrix\periods\Yesterday;
use verbb\metrix\sources\Pirsch;
use verbb\metrix\widgets\data\PlotData;
use verbb\metrix\widgets\Line;

/** An hourly period over any range, as the custom period docs describe. */
class PirschHourlyRangePeriod extends Yesterday
{
    public static array $current = [];
    public static array $previous = [];

    public static function getDateRange(): array
    {
        return self::$current;
    }

    public static function getPreviousDateRange(): array
    {
        return self::$previous;
    }

    public static function generatePlotDimensions(WidgetData $widgetData, array $rawData): array
    {
        $range = static::getCurrentDateRange();

        return array_map(fn(DateTime $time) => $time->format('Y-m-d H:00:00'), iterator_to_array(new DatePeriod($range['start'], new DateInterval('PT1H'), $range['end']), false));
    }
}

/**
 * Loads a whole Line widget with its comparison. Pirsch adds the same hour of each requested date together, so the
 * stand-in answers with the day of the month for each hour, summed over the dates it was asked for.
 */
function pirschHourlyRangeData(array $current, array $previous, array &$requests): array
{
    $range = fn(array $dates): array => $dates ? ['start' => new DateTime($dates[0]), 'end' => new DateTime($dates[1])] : [];
    PirschHourlyRangePeriod::$current = $range($current);
    PirschHourlyRangePeriod::$previous = $range($previous);

    $source = new Pirsch(['domainId' => 'fixture']);
    $source->handle = 'pirsch' . bin2hex(random_bytes(8));
    $source->cache = ['_settingsKey' => $source->getCacheKey(), 'accessToken' => 'fixture', 'accessTokenExpires' => (new DateTime('+1 hour'))->format(DATE_ATOM)];
    $history = [];
    ProviderHttp::mock($source, [], $history);

    $handler = HandlerStack::create(function(RequestInterface $request) use (&$requests) {
        parse_str($request->getUri()->getQuery(), $query);
        $requests[] = $query['from'] . '..' . $query['to'];
        $total = 0;

        foreach (new DatePeriod(new DateTime($query['from']), new DateInterval('P1D'), new DateTime($query['to'] . ' 23:59:59')) as $date) {
            $total += (int)$date->format('j');
        }

        return Create::promiseFor(new Response(200, [], json_encode(array_map(fn(int $hour) => ['hour' => $hour, 'visitors' => $total], range(0, 23)))));
    });
    $property = new ReflectionProperty($source, '_client');
    $property->setValue($source, new Client(['handler' => $handler] + $property->getValue($source)->getConfig()));

    $widget = new Line(['metric' => 'visitors']);
    $widget->setSource($source);

    return (new PlotData(['widget' => $widget, 'source' => $source, 'period' => PirschHourlyRangePeriod::class, 'metric' => 'visitors']))->getData(true);
}

beforeEach(function() {
    $this->pirschCacheEnabled = Metrix::$plugin->getSettings()->enableCache;
    Metrix::$plugin->getSettings()->enableCache = false;
});

afterEach(function() {
    Metrix::$plugin->getSettings()->enableCache = $this->pirschCacheEnabled;
});

it('charts each date’s own hours, on both lines, for a Pirsch period over more than one date', function(array $current, array $previous, array $rows, array $comparison, array $expectedRequests) {
    $requests = [];
    $data = pirschHourlyRangeData($current, $previous, $requests);

    expect(array_column($data['rows'], 1))->toBe($rows)
        ->and(array_column($data['comparisonRows'], 1))->toBe($comparison)
        ->and($requests)->toBe($expectedRequests);
})->with([
    'last 24 hours' => [
        ['2026-09-13 15:00', '2026-09-14 14:05'], ['2026-09-12 15:00', '2026-09-13 14:05'],
        [...array_fill(0, 9, 13), ...array_fill(0, 15, 14)], [...array_fill(0, 9, 12), ...array_fill(0, 15, 13)],
        ['2026-09-13..2026-09-13', '2026-09-14..2026-09-14', '2026-09-12..2026-09-12', '2026-09-13..2026-09-13'],
    ],
    'last 12 hours, where only the comparison covers two dates' => [
        ['2026-09-14 03:00', '2026-09-14 14:05'], ['2026-09-13 15:00', '2026-09-14 02:05'],
        array_fill(0, 12, 14), [...array_fill(0, 9, 13), ...array_fill(0, 3, 14)],
        ['2026-09-14..2026-09-14', '2026-09-13..2026-09-13', '2026-09-14..2026-09-14'],
    ],
    'one date, compared with one date' => [
        ['2026-09-14 10:00', '2026-09-14 15:05'], ['2026-09-14 04:00', '2026-09-14 09:05'],
        array_fill(0, 6, 14), array_fill(0, 6, 14),
        ['2026-09-14..2026-09-14', '2026-09-14..2026-09-14'],
    ],
]);

it('leaves out Pirsch dates that haven’t started', function() {
    $requests = [];
    $data = pirschHourlyRangeData(['today', 'tomorrow'], ['yesterday', 'today'], $requests);
    [$yesterday, $today] = [new DateTime('yesterday'), new DateTime('today')];

    expect($data['rows'][0][1])->toBe((int)$today->format('j'))
        ->and($data['comparisonRows'][0][1])->toBe((int)$yesterday->format('j'))
        ->and($requests)->toBe(array_map(fn(DateTime $date) => $date->format('Y-m-d..Y-m-d'), [$today, $yesterday, $today]));
});

it('charts a rolling seven days by hour on Pirsch and refuses nine dates before sending a request', function() {
    $requests = [];
    $data = pirschHourlyRangeData(['2026-09-07 15:00', '2026-09-14 14:05'], ['2026-08-31 15:00', '2026-09-07 14:05'], $requests);

    expect(array_count_values(array_column($data['rows'], 1)))->toBe([7 => 9, 8 => 24, 9 => 24, 10 => 24, 11 => 24, 12 => 24, 13 => 24, 14 => 15])
        ->and(array_count_values(array_column($data['comparisonRows'], 1)))->toBe([31 => 9, 1 => 24, 2 => 24, 3 => 24, 4 => 24, 5 => 24, 6 => 24, 7 => 15])
        ->and($requests)->toHaveCount(16);

    foreach ([['2026-09-06 00:00', '2026-09-14 23:59'], []] as $range) {
        $requests = [];
        expect(fn() => pirschHourlyRangeData($range, [], $requests))->toThrow(Exception::class, 'Hourly charts for Pirsch can cover up to seven days.');
        expect($requests)->toBe([]);
    }
});
