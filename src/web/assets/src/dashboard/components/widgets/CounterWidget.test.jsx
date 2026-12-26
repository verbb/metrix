import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, expect, it, vi } from 'vitest';

vi.mock('@dashboard/components/widgets/WidgetSmall', () => ({ WidgetSmall: ({ renderContent, widget }) => renderContent(widget.chartData) }));
vi.mock('@utils', async() => ({
    cn: (...classes) => classes.filter(Boolean).join(' '),
    ...(await import('../../../utils/format/index.js')),
}));

import { CounterWidget } from './CounterWidget.jsx';

beforeEach(() => {
    globalThis.React = React;
});

it.each([
    [57.84, '+57.84%'],
    [-36.64, '-36.64%'],
])('keeps the sign of a change in front of its number in right-to-left CPs', (change, expected) => {
    const html = renderToStaticMarkup(<CounterWidget widget={{ chartData: {
        cols: [
            { type: 'integer', labelFormat: 'numberLong' },
            { type: 'float', labelFormat: 'percentageChange', label: 'from previous 30 days' },
        ],
        rows: [[15784, change]],
    } }} />);

    expect(html).toContain(`>${expected}</span>`);
    expect(html).toMatch(/<span dir="ltr"[^>]*>[+-][\d.]+%<\/span>/);
    // The gap is on the side of the change, whichever side that is.
    expect(html).toMatch(/<span class="ms-1">from previous 30 days<\/span>/);
});
