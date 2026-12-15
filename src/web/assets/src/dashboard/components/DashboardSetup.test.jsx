import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, expect, it, vi } from 'vitest';

vi.mock('@verbb/plugin-kit-react/components/Button', () => ({
    Button: ({ children, href }) => <a href={href}>{children}</a>,
}));
vi.mock('@verbb/plugin-kit-react/components/SetupChecklist', () => ({
    SetupChecklist: ({ children }) => <div>{children}</div>,
    SetupStep: ({ children }) => <div>{children}</div>,
}));
vi.mock('@dashboard/components/AddWidgetsMenu', () => ({
    AddWidgetsMenu: () => <div>Add widgets</div>,
}));
vi.mock('@dashboard/hooks/useAppStore', () => ({
    default: (selector) => selector({
        sources: [],
        viewOptions: [{ value: 'default' }],
        canManageViewLayouts: true,
    }),
}));

import { DashboardSetup } from './DashboardSetup.jsx';

beforeEach(() => {
    globalThis.React = React;
    globalThis.Craft = {
        t: (_category, message, params = {}) => message.replace(/\{(\w+)\}/g, (match, key) => params[key] ?? match),
    };
});

const renderSetup = (connect) => {
    return renderToStaticMarkup(
        <DashboardSetup
            setup={{
                canManageSources: true,
                canConnectSources: true,
                source: { done: true, url: '/new' },
                connect: { done: false, sourceName: 'Umami', url: '/edit', ...connect },
                widgets: { done: false },
            }}
            loadingPresets={false}
            onPresetSelect={() => {}}
            onNewWidget={() => {}}
        />,
    );
};

it('asks to connect a source that is not connected yet', () => {
    const html = renderSetup({ needsEnabling: false });

    expect(html).toContain('Connect “Umami” so Metrix can read its data.');
    expect(html).toContain('<a href="/edit">Connect source</a>');
});

it('asks to turn on a source that is connected but disabled', () => {
    const html = renderSetup({ needsEnabling: true });

    expect(html).toContain('“Umami” is connected. Turn on its Enabled setting so Metrix can read its data.');
    expect(html).toContain('<a href="/edit">Enable source</a>');
    expect(html).not.toContain('Connect source');
});
