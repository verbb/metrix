import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, expect, it, vi } from 'vitest';

const rendered = vi.hoisted(() => ({ chartProps: null }));

// The real '@utils' barrel loads Plugin Kit web components, which need a DOM.
vi.mock('@utils', async () => ({
    ...(await import('@utils/constants')),
    ...(await import('@utils/format')),
    ...(await import('@utils/theme')),
}));
vi.mock('@icons/widgetIcons', () => ({ WIDGET_ICONS: {} }));
vi.mock('@dashboard/components/widgets/WidgetLarge', () => ({ WidgetLarge: ({ renderContent, widget }) => renderContent(widget.chartData) }));
vi.mock('@dashboard/components/charts/ChartRenderer', () => ({
    ChartRenderer: ({ chartProps }) => {
        rendered.chartProps = chartProps;

        return null;
    },
}));

import { LineWidget } from './LineWidget.jsx';

const cols = [
    { type: 'date', labelFormat: 'datePeriodYearShort', tooltipFormat: 'datePeriodYearLong', label: 'Date', id: 'date' },
    { type: 'integer', labelFormat: 'numberShort', tooltipFormat: 'numberLong', label: 'Page views', id: 'pageviews' },
    { type: 'integer', labelFormat: 'numberShort', tooltipFormat: 'numberLong', label: 'Previous period', id: 'previous' },
];

function renderLine(chartData) {
    renderToStaticMarkup(<LineWidget widget={{ data: { type: 'line', metricLabel: 'Page views' }, chartData }} />);

    return rendered.chartProps;
}

function pointRadii(dataset) {
    return dataset.data.map((_value, dataIndex) => dataset.pointRadius({ dataset, dataIndex }));
}

beforeEach(() => {
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };
    rendered.chartProps = null;
});

it('draws a single bucket as a centred marker on both series', () => {
    const { data, options } = renderLine({
        cols,
        rows: [['2026-12-01', 431]],
        comparisonRows: [['2026-12-01', 380]],
    });

    expect(data.datasets).toHaveLength(2);
    expect(pointRadii(data.datasets[0])).toEqual([4]);
    expect(pointRadii(data.datasets[1])).toEqual([4]);
    expect(options.scales.x.offset).toBe(true);
});

it('marks a lone first bucket of a period still in progress', () => {
    const rows = Array.from({ length: 31 }, (_value, index) => [`2026-12-${String(index + 1).padStart(2, '0')}`, index === 0 ? 431 : null]);
    const { data, options } = renderLine({
        cols,
        rows,
        comparisonRows: rows.map(([date], index) => [date, 300 + index]),
    });

    expect(pointRadii(data.datasets[0])[0]).toBe(4);
    expect(pointRadii(data.datasets[0]).slice(1).every((radius) => radius === 0)).toBe(true);
    expect(pointRadii(data.datasets[1]).every((radius) => radius === 0)).toBe(true);
    expect(options.scales.x.offset).toBeUndefined();
});

it('keeps multi-point lines markerless', () => {
    const { data, options } = renderLine({
        cols: cols.slice(0, 2),
        rows: [['2026-11-01', 961], ['2026-12-01', 431]],
    });

    expect(pointRadii(data.datasets[0])).toEqual([0, 0]);
    expect(options.elements.point.radius).toBe(0);
    expect(options.scales.x.ticks.align).toBe('inner');
});
