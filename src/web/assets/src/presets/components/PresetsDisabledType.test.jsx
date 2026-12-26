import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it, vi } from 'vitest';

vi.mock('@verbb/plugin-kit-react/components/Button', () => ({ Button: 'button' }));
vi.mock('@verbb/plugin-kit-react/components/Dialog', () => ({ Dialog: 'dialog' }));
vi.mock('@verbb/plugin-kit-react/components/Icon', () => ({ Icon: 'span' }));
vi.mock('@components/WidthPicker', () => ({ WidthPicker: () => null }));
vi.mock('@presets/components/PresetNew', () => ({ PresetNew: () => null }));
vi.mock('@presets/components/PresetSettings', () => ({ PresetSettings: () => null }));
vi.mock('@dashboard/hooks/useWidgetSettingsStore', () => ({
    // The server only sends the settings of types that are turned on.
    default: (selector) => selector({ settings: { 'verbb\\metrix\\widgets\\Counter': [] } }),
}));
vi.mock('@utils', () => ({ cn: (...classes) => classes.join(' ') }));

import { Presets } from './Presets.jsx';

const render = (type, meta) => renderToStaticMarkup(<Presets widgets={[{
    __id: 'widget', component: { meta }, data: { type, metricLabel: 'Active Users', period: 'Last7Days', periodLabel: 'Last 7 Days', width: '1' },
}]} />);

it('offers no Edit Widget button for a type that is turned off', () => {
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };

    const html = render('verbb\\metrix\\widgets\\Realtime', { name: 'Realtime' });
    expect(html).toContain('Active Users');
    expect(html).toContain('Widget type unavailable - Last 7 Days');
    expect(html).toContain('Remove Widget');
    expect(html).not.toContain('Edit Widget');
});

it('keeps the Edit Widget button for a type that is turned on', () => {
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };

    const html = render('verbb\\metrix\\widgets\\Counter', { name: 'Counter' });
    expect(html).toContain('Counter - Last 7 Days');
    expect(html).toContain('Edit Widget');
});
