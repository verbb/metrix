import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import {
    describe, expect, it, vi,
} from 'vitest';

vi.mock('@utils', async() => ({
    cn: (...classes) => classes.join(' '),
    ...(await import('../../../utils/format/index.js')),
}));

import { ChartTooltip } from './ChartTooltip.jsx';

it('preserves an observed zero percentage in chart tooltips', () => {
    globalThis.React = React;
    const html = renderToStaticMarkup(<ChartTooltip visibility data={{
        widget: { data: { metricLabel: 'Bounce rate' } },
        tooltipModel: { dataPoints: [{ raw: 0, label: 'Today', dataset: { label: 'Current', yAxisID: 'y', xAxisFormatter: 'string', yAxisFormatter: 'percentage' } }] },
    }} />);
    expect(html).toContain('>0%</span>');
});

it('keeps a path label left to right in chart tooltips', () => {
    globalThis.React = React;
    const html = renderToStaticMarkup(<ChartTooltip visibility data={{
        widget: { data: { metricLabel: 'Page views' } },
        tooltipModel: { dataPoints: [{ raw: 12, label: '/about', dataset: { label: 'Page views', yAxisID: 'y', xAxisFormatter: 'string', yAxisFormatter: 'number' } }] },
    }} />);
    expect(html).toContain('<span dir="ltr">/about</span>');
});

describe('buckets with and without a value', () => {
    const tooltip = (dataPoints) => {
        globalThis.React = React;
        globalThis.Craft = { t: (_category, message) => message };

        const html = renderToStaticMarkup(<ChartTooltip visibility data={{
            widget: { data: { metricLabel: 'Page views' } },
            tooltipModel: { dataPoints },
        }} />);

        return [...html.matchAll(/<span class="text-base font-bold">([^<]*)<\/span>/g)].map((match) => match[1]);
    };
    const point = (raw, yAxisFormatter, label = 'Page views') => ({
        raw, label: '2026-12-31', dataset: { label, yAxisID: 'y', xAxisFormatter: 'datePeriodMonthLong', yAxisFormatter },
    });

    it.each([
        ['numberLong', '0'],
        ['numberShort', '0'],
        ['percentage', '0%'],
        ['duration', '0s'],
        ['moneyLong', '0'],
        ['moneyShort', '0'],
    ])('says there is no data for a missing %s value, and still shows a real zero', (formatter, zero) => {
        expect(tooltip([point(null, formatter)])).toEqual(['No data']);
        expect(tooltip([point(undefined, formatter)])).toEqual(['No data']);
        expect(tooltip([point(0, formatter)])).toEqual([zero]);
    });

    it('keeps the value of the previous period beside a missing one', () => {
        expect(tooltip([point(null, 'numberLong'), point(1240, 'numberLong', 'Previous period')])).toEqual(['No data', '1,240']);
    });
});
