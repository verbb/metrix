import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, expect, it, vi } from 'vitest';

const state = vi.hoisted(() => ({ current: {} }));

vi.mock('@verbb/plugin-kit-react/components/Button', () => ({
    Button: ({ children }) => <button type="button">{children}</button>,
}));
vi.mock('@verbb/plugin-kit-react/components/StatePanel', () => ({
    StatePanel: ({ heading, children }) => <section><h2>{heading}</h2>{children}</section>,
}));
vi.mock('@dashboard/components/AddWidgetsMenu', () => ({
    AddWidgetsMenu: () => <div>Add widgets menu</div>,
}));
vi.mock('@dashboard/hooks/useAppStore', () => ({
    default: (selector) => selector(state.current),
}));
vi.mock('@utils', () => ({ getErrorMessage: () => null }));

import { DashboardEmptyState } from './DashboardEmptyState.jsx';

beforeEach(() => {
    globalThis.React = React;
    globalThis.Craft = {
        t: (_category, message, params = {}) => message.replace(/\{(\w+)\}/g, (match, key) => params[key] ?? match),
        getCpUrl: (path) => `/admin/${path}`,
    };
    state.current = { canManageViewLayouts: true, currentView: 'traffic', hiddenWidgetTypes: {} };
});

const renderEmptyView = () => {
    return renderToStaticMarkup(<DashboardEmptyState type="noWidgets" onPresetSelect={() => {}} onNewWidget={() => {}} />);
};

const renderNoSources = () => {
    return renderToStaticMarkup(<DashboardEmptyState type="noSources" />);
};

it('says to add a source when there are none', () => {
    state.current = { canManageSources: true, unavailableSources: [] };
    const html = renderNoSources();

    expect(html).toContain('No sources available');
    expect(html).toContain('Add and connect a source to see its data here.');
    expect(html).not.toContain('turned off');
});

it('says every source is unavailable, whether or not someone can manage sources', () => {
    const unavailableSources = [{ label: 'Shop', value: 'shop', reason: 'disabled' }];

    state.current = { canManageSources: true, unavailableSources };
    const manager = renderNoSources();
    state.current = { canManageSources: false, unavailableSources };
    const viewer = renderNoSources();

    for (const html of [manager, viewer]) {
        expect(html).toContain('No sources available');
        expect(html).toContain('Every source is turned off or not fully set up');
        expect(html).not.toContain('Add and connect a source');
    }

    expect(manager).toContain('<button');
    expect(viewer).not.toContain('<button');
});

it('offers presets for a view with no widgets', () => {
    state.current.hiddenWidgetTypes = { other: ['Realtime'] };
    const html = renderEmptyView();

    expect(html).toContain('No widgets yet');
    expect(html).toContain('Add widgets menu');
    expect(html).not.toContain('This view’s widgets are hidden');
});

it('explains a view whose widgets all have a hidden type, without offering presets', () => {
    state.current.hiddenWidgetTypes = { traffic: ['Realtime', 'Heatmap'] };
    const html = renderEmptyView();

    expect(html).toContain('This view’s widgets are hidden');
    expect(html).toContain('turned off in Metrix settings or no longer installed (Realtime, Heatmap)');
    expect(html).toContain('<button type="button">New widget</button>');
    expect(html).not.toContain('No widgets yet');
    expect(html).not.toContain('Add widgets menu');
});

it('explains hidden widgets to someone who can’t change the view, with no actions', () => {
    state.current = { canManageViewLayouts: false, currentView: 'traffic', hiddenWidgetTypes: { traffic: ['Realtime'] } };
    const html = renderEmptyView();

    expect(html).toContain('This view’s widgets are hidden');
    expect(html).not.toContain('<button');
    expect(html).not.toContain('Add widgets menu');
});

// PHP sends an empty list when no view has a hidden widget, and `constructor` is on every object.
it.each([['map', []], ['filter', []], ['constructor', { other: ['Realtime'] }]])('offers presets for an empty view with the handle %s', (handle, hiddenWidgetTypes) => {
    state.current = { ...state.current, currentView: handle, hiddenWidgetTypes };

    expect(renderEmptyView()).toContain('No widgets yet');
});
