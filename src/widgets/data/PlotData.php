<?php
namespace verbb\metrix\widgets\data;

use verbb\metrix\base\WidgetData;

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
                $rawData[$dimension] ?? $defaultValue,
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

            // Align by bucket index — previous period uses different date keys than the current x-axis.
            foreach ($rows as $index => $row) {
                $previousDimension = $previousDimensions[$index] ?? null;
                $comparisonValue = null;

                // To-date periods only fetch the previous period up to the same point in time, so
                // buckets after that (or with no matching previous bucket) have no value, not zero.
                if ($previousDimension !== null) {
                    $defaultValue = new DateTime($previousDimension) <= $previousPeriodEnd ? 0 : null;
                    $comparisonValue = $previousRawData[$previousDimension] ?? $defaultValue;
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
