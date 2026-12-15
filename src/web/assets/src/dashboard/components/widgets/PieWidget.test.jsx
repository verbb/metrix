import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';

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

import { preprocessPieRows } from '@dashboard/components/charts/chartOptions';
import { PieWidget } from './PieWidget.jsx';

function metricCols(labelFormat, label) {
    return [
        { type: 'string', label: 'Page', id: 'path' },
        { type: 'float', labelFormat, label, id: 'metric' },
    ];
}

// 100 pages with bounce rates from 30% to 69.6%, as the Umami mock returned them.
const bounceRows = Array.from({ length: 100 }, (_value, index) => [`/page-${99 - index}`, Math.round((69.6 - (index * 0.4)) * 10) / 10]);

// A realistic spread, with two short visits well under 1% of the total.
const durationRows = [['/docs', 1200], ['/blog', 900], ['/', 600], ['/pricing', 450], ['/about', 300], ['/contact', 250], ['/careers', 200], ['/legal', 150], ['/thank-you', 6], ['/login', 4]];

function renderPie(chartData) {
    renderToStaticMarkup(<PieWidget widget={{ data: { type: 'pie', metricLabel: chartData.cols[1].label }, chartData }} />);

    return rendered.chartProps.data;
}

beforeEach(() => {
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };
    rendered.chartProps = null;
});

describe('preprocessPieRows', () => {
    it('groups small slices of an additive metric into Other', () => {
        const rows = [['/home', 900], ['/blog', 95], ['/a', 3], ['/b', 2]];

        expect(preprocessPieRows(rows, 1, { labelFormat: 'numberShort' })).toEqual([['/home', 900], ['/blog', 95], ['Other', 5]]);
        expect(preprocessPieRows(rows, 1)).toEqual([['/home', 900], ['/blog', 95], ['Other', 5]]);
    });

    it('never adds rates or averages together', () => {
        expect(preprocessPieRows(bounceRows, 1, { labelFormat: 'percentage' })).toEqual(bounceRows);
        expect(preprocessPieRows(durationRows, 1, { labelFormat: 'duration' })).toEqual(durationRows);
    });
});

describe('PieWidget', () => {
    it('shows every page of a bounce rate pie with its own rate', () => {
        const { labels, datasets } = renderPie({ cols: metricCols('percentage', 'Bounce rate'), rows: bounceRows });

        expect(labels).toHaveLength(100);
        expect(labels).not.toContain('Other');
        expect(Math.max(...datasets[0].data)).toBe(69.6);
    });

    it('keeps short average visit durations as their own slices', () => {
        const { labels, datasets } = renderPie({ cols: metricCols('duration', 'Average visit duration'), rows: durationRows });

        expect(labels).toEqual(durationRows.map(([page]) => page));
        expect(datasets[0].data.slice(-2)).toEqual([6, 4]);
    });

    it('still groups small slices of a count metric', () => {
        const { labels, datasets } = renderPie({
            cols: metricCols('numberShort', 'Page views'),
            rows: [['/home', 900], ['/blog', 95], ['/a', 3], ['/b', 2]],
        });

        expect(labels).toEqual(['/home', '/blog', 'Other']);
        expect(datasets[0].data).toEqual([900, 95, 5]);
    });
});
