import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({ app: {}, header: null, empty: null, post: vi.fn(), loadWidgets: vi.fn() }));

vi.mock('@verbb/plugin-kit-react/components/Spinner', () => ({ Spinner: () => null }));
vi.mock('@dashboard/components/DashboardHeader', () => ({ DashboardHeader: (props) => { mocks.header = props; return null; } }));
vi.mock('@dashboard/components/DashboardWidgets', () => ({ DashboardWidgets: () => null }));
vi.mock('@dashboard/components/DashboardEmptyState', () => ({
    DashboardEmptyState: (props) => { mocks.empty = props; return null; },
    PresetError: () => null,
}));
vi.mock('@dashboard/components/DashboardSetup', () => ({ DashboardSetup: () => null }));
vi.mock('@dashboard/components/widgets/WidgetNew', () => ({ WidgetNewDialog: () => null }));
vi.mock('@dashboard/hooks/useAppStore', () => ({ default: (selector) => selector(mocks.app) }));
vi.mock('@dashboard/hooks/useWidgetStore', () => ({
    default: (selector) => selector({ widgets: [], loadWidgets: mocks.loadWidgets, clearWidgets: () => {}, fetchAllWidgetData: () => {} }),
}));
vi.mock('@utils', () => ({ api: { post: mocks.post }, setQueryParam: () => {} }));
vi.mock('@utils/widgets', () => ({ preloadWidgets: (widgets) => widgets }));

import { Dashboard } from './Dashboard.jsx';

const presetRequests = () => mocks.post.mock.calls.filter(([action]) => action === 'apply-preset');

beforeEach(() => {
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };
    vi.spyOn(console, 'error').mockImplementation(() => {});
    mocks.post.mockReset();
    mocks.loadWidgets.mockReset();
    mocks.app = {
        viewOptions: [{ value: 'news' }, { value: 'shop' }], currentView: 'news', sources: [{ value: 'umami' }],
        setCurrentView: () => {}, setGlobalPeriod: () => {}, canManageViewLayouts: true,
    };
    renderToStaticMarkup(<Dashboard />);
});

it('ignores a second preset while the first is being applied', async() => {
    let answer;
    mocks.post.mockImplementationOnce(() => new Promise((resolve) => { answer = resolve; }));
    mocks.post.mockRejectedValue(new Error('Presets can only be applied to an empty dashboard.'));

    // Both clicks land before React renders the first one's loading state.
    const first = mocks.empty.onPresetSelect('overview');
    const second = mocks.empty.onPresetSelect('overview');
    answer({ data: [{ id: 1 }] });
    await Promise.all([first, second]);

    expect(presetRequests()).toHaveLength(1);
    expect(mocks.loadWidgets).toHaveBeenCalledExactlyOnceWith([{ id: 1 }]);
});

it('accepts another preset after one fails', async() => {
    mocks.post.mockRejectedValueOnce(new Error('offline')).mockResolvedValueOnce({ data: [{ id: 1 }] });

    await mocks.empty.onPresetSelect('overview');
    await mocks.empty.onPresetSelect('overview');

    expect(mocks.loadWidgets).toHaveBeenCalledExactlyOnceWith([{ id: 1 }]);
});

it('accepts a preset in another view while one is still being applied', async() => {
    let answer;
    mocks.post.mockImplementationOnce(() => new Promise((resolve) => { answer = resolve; }));
    const first = mocks.empty.onPresetSelect('overview');
    mocks.post.mockResolvedValueOnce({ data: [] });
    await mocks.header.onChangeView('shop');
    mocks.loadWidgets.mockReset();

    mocks.post.mockResolvedValueOnce({ data: [{ id: 2 }] });
    await mocks.empty.onPresetSelect('overview');
    answer({ data: [{ id: 1 }] });
    await first;

    expect(presetRequests()).toHaveLength(2);
    expect(mocks.loadWidgets).toHaveBeenCalledExactlyOnceWith([{ id: 2 }]);
});
