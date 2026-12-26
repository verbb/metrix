<?php
namespace verbb\metrix\widgets\data;

use verbb\metrix\base\WidgetData;
use verbb\metrix\sources\Matomo;

use Craft;

use DateTime;

class PlotData extends WidgetData
{
    // Protected Methods
    // =========================================================================

    protected function formatData(array $rawData): array
    {
        $rows = [];
        $comparisonRows = [];

        // Buckets that started after the data was fetched have no value, even if they've started by now.
        $fetchedAt = $this->getDataFetchedAt();

        // Generate all possible dimensions for the current period
        foreach ($this->period::generatePlotDimensions($this, $rawData) as $dimension) {
            $value = $rawData[$dimension] ?? 0;

            // Some providers send 0 for buckets that haven't started, which have no value yet. Anything else
            // stays, as a provider in a time zone ahead of Craft's can already have figures for them.
            if (new DateTime($dimension) >= $fetchedAt && is_numeric($value) && (float)$value === 0.0) {
                $value = null;
            }

            if ($this->_hasNoFigure($rawData, $dimension)) {
                $value = null;
            }

            $rows[] = [
                $dimension,
                $value,
            ];
        }

        // Sort rows just in case
        usort($rows, function($a, $b) {
            return strcmp($a[0], $b[0]);
        });

        // Chart metadata from the period
        $chartMetadata = $this->period::getChartMetadata();

        $cols = [
            [
                'type' => 'date',
                'labelFormat' => $chartMetadata['xAxisLabelFormat'],
                'tooltipFormat' => $chartMetadata['tooltipFormat'],
                'label' => Craft::t('metrix', 'Date'),
                'id' => 'date',
            ],
            [
                'type' => 'integer',
                'labelFormat' => $this->getMetricFormat('numberShort'),
                'tooltipFormat' => $this->getMetricFormat('numberLong'),
                'label' => $this->widget->getMetricLabel(),
                'id' => $this->metric,
            ],
        ];

        [$previousRawData, $previousFetchedEnd] = $this->period::previousDisplayName() ? $this->_fetchPreviousPeriodData() : [null, null];

        if ($previousRawData !== null) {
            $previousPeriodRange = $this->period::getPreviousDateRange();
            $previousDimensions = $this->period::withDateRange(
                $previousPeriodRange,
                fn() => $this->period::generatePlotDimensions($this, $previousRawData),
            );

            // Use the range's end when it was fetched, which can be at another time than the current period.
            $previousPeriodEnd = $previousFetchedEnd ?? $this->getPeriodRangeEnd($previousPeriodRange) ?? $fetchedAt;

            // Align by bucket index — previous period uses different date keys than the current x-axis.
            foreach ($rows as $index => $row) {
                $previousDimension = $previousDimensions[$index] ?? null;
                $comparisonValue = null;

                // To-date periods only compare with the previous period up to the same point in time, so
                // buckets after that (or with no matching previous bucket) have no value, not zero.
                // Providers that only take whole dates still return them, but without the empty ones.
                if ($previousDimension !== null && new DateTime($previousDimension) <= $previousPeriodEnd) {
                    $comparisonValue = $previousRawData[$previousDimension] ?? 0;
                }

                if ($previousDimension !== null && $this->_hasNoFigure($previousRawData, $previousDimension)) {
                    $comparisonValue = null;
                }

                $comparisonRows[] = [
                    $row[0],
                    $comparisonValue,
                ];
            }

            $cols[] = [
                'type' => 'integer',
                'labelFormat' => $this->getMetricFormat('numberShort'),
                'tooltipFormat' => $this->getMetricFormat('numberLong'),
                'label' => Craft::t('metrix', 'Previous period'),
                'id' => 'previous',
            ];
        }

        $payload = [
            'cols' => $cols,
            'rows' => $rows,
        ];

        if ($comparisonRows) {
            $payload['comparisonRows'] = $comparisonRows;
        }

        return $payload;
    }


    // Private Methods
    // =========================================================================

    /**
     * Matomo sends `null` for part of a month it can't give a figure for. Other sources' `null` still reads as 0, such
     * as Fathom's bounce rate for a day with no visits.
     */
    private function _hasNoFigure(array $rawData, string $dimension): bool
    {
        return $this->source instanceof Matomo && array_key_exists($dimension, $rawData) && $rawData[$dimension] === null;
    }

    /**
     * Cached previous-period fetch — mirrors CounterData but returns the raw keyed map, and the end of the range it covers.
     */
    private function _fetchPreviousPeriodData(): array
    {
        $previousPeriodRange = $this->period::getPreviousDateRange();
        // Retain the view scope and cache policy when comparing the same audience.
        $previousWidgetData = clone $this;

        $previousRawData = $this->period::withDateRange(
            $previousPeriodRange,
            fn() => $previousWidgetData->remember(
                'previous',
                fn() => $this->fetchPreviousData($previousWidgetData),
            ),
        );

        return [$previousRawData, $previousWidgetData->getDataRangeEnd()];
    }
}
