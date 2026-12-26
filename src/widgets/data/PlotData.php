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

        $now = new DateTime();

        // Generate all possible dimensions for the current period
        foreach ($this->period::generatePlotDimensions($this, $rawData) as $dimension) {
            $defaultValue = new DateTime($dimension) < $now ? 0 : null;

            $rows[] = [
                $dimension,
                $this->_hasNoFigure($rawData, $dimension) ? null : ($rawData[$dimension] ?? $defaultValue),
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

        $previousRawData = $this->period::previousDisplayName() ? $this->_fetchPreviousPeriodData() : null;

        if ($previousRawData !== null) {
            $previousPeriodRange = $this->period::getPreviousDateRange();
            $previousDimensions = $this->period::withDateRange(
                $previousPeriodRange,
                fn() => $this->period::generatePlotDimensions($this, $previousRawData),
            );

            // An open-ended previous range runs up to now.
            $previousPeriodEnd = $previousPeriodRange['end'] ?? $now;

            // An end of exactly midnight is a plain date from a custom period, so it means the whole day.
            if ($previousPeriodEnd->format('H:i:s.u') === '00:00:00.000000') {
                $previousPeriodEnd = (clone $previousPeriodEnd)->setTime(23, 59, 59);
            }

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
     * Cached previous-period fetch — mirrors CounterData but returns the raw keyed map.
     */
    private function _fetchPreviousPeriodData(): ?array
    {
        $previousPeriodRange = $this->period::getPreviousDateRange();
        // Retain the view scope and cache policy when comparing the same audience.
        $previousWidgetData = clone $this;

        return $this->period::withDateRange(
            $previousPeriodRange,
            fn() => $previousWidgetData->remember(
                'previous',
                fn() => $this->fetchPreviousData($previousWidgetData),
            ),
        );
    }
}
