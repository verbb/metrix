<?php
namespace verbb\metrix\widgets\data;

use verbb\metrix\base\Source;
use verbb\metrix\base\WidgetData;
use verbb\metrix\periods\Today;
use Craft;

class CounterData extends WidgetData
{
    // Protected Methods
    // =========================================================================

    protected function formatData(array $rawData): array
    {
        $total = array_sum($rawData);

        // Check if the period supports previous data
        if ($this->period::previousDisplayName()) {
            // Today compares with yesterday up to the same time. A provider that only takes whole dates would count
            // all of yesterday, so there's no fair change to show and the previous period isn't fetched.
            $change = $this->_isWholeDayComparison() ? null : $this->calculatePercentageChange($total);

            $previousLabel = Craft::t('metrix', 'from {label}', ['label' => strtolower($this->period::previousDisplayName())]);

            return [
                'cols' => [
                    ['type' => is_float($total) ? 'float' : 'integer', 'labelFormat' => $this->getMetricFormat('numberLong')],
                    ['type' => 'float', 'labelFormat' => 'percentageChange', 'label' => $previousLabel],
                ],
                'rows' => [[$total, $change]],
            ];
        }

        return [
            'cols' => [
                ['type' => is_float($total) ? 'float' : 'integer', 'labelFormat' => $this->getMetricFormat('numberLong')],
            ],
            'rows' => [[$total]],
        ];
    }

    protected function calculatePercentageChange(int|float $currentValue): ?float
    {
        $previousPeriodRange = $this->period::getPreviousDateRange();
        $originalRange = $this->period::$currentDateRange;
        // Retain the view scope and cache policy when comparing the same audience.
        $previousWidgetData = clone $this;

        try {
            $this->period::$currentDateRange = $previousPeriodRange;

            $previousData = $previousWidgetData->remember(
                'previous',
                fn() => $this->fetchPreviousData($previousWidgetData),
            );
        } finally {
            $this->period::$currentDateRange = $originalRange;
        }

        if ($previousData === null) {
            return null;
        }

        $previousValue = array_sum($previousData);

        // There's no percentage change from an empty previous period, or from a negative one, such as revenue after
        // refunds, where dividing by it would reverse the direction. Return null rather than 0, which reads as
        // unchanged and is only true when both periods are the same.
        if ($previousValue <= 0) {
            return $currentValue == $previousValue ? 0.0 : null;
        }

        return round((($currentValue - $previousValue) / $previousValue) * 100, 2);
    }


    // Private Methods
    // =========================================================================

    private function _isWholeDayComparison(): bool
    {
        return is_a($this->period, Today::class, true)
            && $this->source instanceof Source
            && !$this->source->supportsPartialDayRanges();
    }
}
