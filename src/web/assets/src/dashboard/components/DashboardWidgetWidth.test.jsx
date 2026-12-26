import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it, vi } from 'vitest';

vi.mock('@utils', () => ({ cn: (...classes) => classes.filter(Boolean).join(' ') }));
vi.mock('@utils/widgets', () => ({ getWidgetComponent: () => ({ wrapperClassName }) => <div data-widget className={wrapperClassName} /> }));

import { DashboardWidgets } from './DashboardWidgets.jsx';

// The server sends strings. The width picker sets a number, which is on screen until its save returns.
it.each([
    ['1', 'col-span-1'],
    ['2', 'col-span-1 lg:col-span-2'],
    ['3', 'col-span-1 lg:col-span-3'],
    [1, 'col-span-1'],
    [2, 'col-span-1 lg:col-span-2'],
    [3, 'col-span-1 lg:col-span-3'],
])('draws a widget with the width %j in its columns', (width, className) => {
    globalThis.React = React;
    const html = renderToStaticMarkup(<DashboardWidgets widgets={[{ __id: 'w', data: { type: 'line', width } }]} />);

    expect(html).toContain(`<div data-widget="true" class="${className}">`);
});
