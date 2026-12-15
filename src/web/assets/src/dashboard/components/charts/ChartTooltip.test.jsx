import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it, vi } from 'vitest';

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
