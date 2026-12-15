import React from 'react';
import { expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({ effects: [], fetch: vi.fn() }));
vi.mock('react', async(original) => ({ ...await original(), useEffect: effect => { mocks.effects.push(effect); } }));
vi.mock('@components/FadeIn', () => ({ FadeIn: () => null }));
vi.mock('@dashboard/components/widgets/WidgetHeader', () => ({ WidgetHeader: () => null }));
vi.mock('@dashboard/components/widgets/WidgetLoading', () => ({ WidgetLoading: () => null }));
vi.mock('@dashboard/components/widgets/WidgetError', () => ({ WidgetError: () => null }));
vi.mock('@dashboard/components/widgets/WidgetEmpty', () => ({ WidgetEmpty: () => null }));
vi.mock('@dashboard/hooks/useAppStore', () => ({ default: (selector) => selector({ realtimeInterval: 1000 }) }));
vi.mock('@dashboard/hooks/useWidgetStore', () => ({ default: (selector) => selector({ fetchWidgetData: mocks.fetch }) }));
vi.mock('@utils', () => ({ cn: (...classes) => classes.join(' ') }));

import { Widget } from './Widget.jsx';

it('lets a slow realtime request finish before scheduling another poll', () => {
    globalThis.React = React;
    vi.useFakeTimers();
    mocks.effects = [];
    mocks.fetch.mockReset().mockResolvedValue({});
    try {
        Widget({ widget: { __id: 'slow', data: { id: 1, type: 'verbb\\metrix\\widgets\\Realtime' }, waitForData: true, loading: true }, renderContent: () => null });
        const cleanupPending = mocks.effects[1]();
        vi.advanceTimersByTime(5000);
        expect(mocks.fetch).not.toHaveBeenCalled();
        cleanupPending?.();

        mocks.effects = [];
        Widget({ widget: { __id: 'slow', data: { id: 1, type: 'verbb\\metrix\\widgets\\Realtime' }, waitForData: false, chartData: { rows: [[12]] } }, renderContent: () => null });
        const cleanupReady = mocks.effects[1]();
        vi.advanceTimersByTime(1000);
        expect(mocks.fetch).toHaveBeenCalledExactlyOnceWith('slow');
        cleanupReady?.();
        vi.advanceTimersByTime(5000);
        expect(mocks.fetch).toHaveBeenCalledTimes(1);
    } finally {
        vi.useRealTimers();
    }
});

const realtimeWidget = (overrides) => ({
    __id: 'rt',
    data: { id: 1, type: 'verbb\\metrix\\widgets\\Realtime' },
    waitForData: false,
    chartData: { rows: [[12]] },
    ...overrides,
});

// Runs the polling effect for one render and returns its cleanup.
const startPolling = (widget) => {
    mocks.effects = [];
    Widget({ widget, renderContent: () => null });

    return mocks.effects[1]();
};

it('tries a failed realtime poll again with longer gaps each time', () => {
    globalThis.React = React;
    vi.useFakeTimers();
    mocks.fetch.mockReset().mockResolvedValue({});
    try {
        const error = { message: 'Trying again.', retryable: true };

        // The first attempt after a failure waits the normal interval.
        let cleanup = startPolling(realtimeWidget({ error, failedPolls: 1 }));
        vi.advanceTimersByTime(999);
        expect(mocks.fetch).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(mocks.fetch).toHaveBeenCalledExactlyOnceWith('rt', { retry: true });
        cleanup?.();

        // The third failure in a row waits four intervals.
        mocks.fetch.mockClear();
        cleanup = startPolling(realtimeWidget({ error, failedPolls: 3 }));
        vi.advanceTimersByTime(3999);
        expect(mocks.fetch).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(mocks.fetch).toHaveBeenCalledOnce();
        cleanup?.();

        // The wait stops growing at five minutes.
        mocks.fetch.mockClear();
        cleanup = startPolling(realtimeWidget({ error, failedPolls: 40 }));
        vi.advanceTimersByTime(5 * 60 * 1000 - 1);
        expect(mocks.fetch).not.toHaveBeenCalled();
        vi.advanceTimersByTime(1);
        expect(mocks.fetch).toHaveBeenCalledOnce();
        cleanup?.();

        // A successful poll goes back to the normal interval.
        mocks.fetch.mockClear();
        cleanup = startPolling(realtimeWidget({ error: null, failedPolls: 0 }));
        vi.advanceTimersByTime(1000);
        expect(mocks.fetch).toHaveBeenCalledExactlyOnceWith('rt');
        cleanup?.();
    } finally {
        vi.useRealTimers();
    }
});

it('stops polling after a failure that would only repeat', () => {
    globalThis.React = React;
    vi.useFakeTimers();
    mocks.fetch.mockReset().mockResolvedValue({});
    try {
        const cleanup = startPolling(realtimeWidget({ error: { message: 'Failed.', retryable: false } }));
        vi.advanceTimersByTime(60 * 60 * 1000);
        expect(mocks.fetch).not.toHaveBeenCalled();
        cleanup?.();
    } finally {
        vi.useRealTimers();
    }
});

it('waits for a retry that is still running before scheduling another', () => {
    globalThis.React = React;
    vi.useFakeTimers();
    mocks.fetch.mockReset().mockResolvedValue({});
    try {
        const cleanup = startPolling(realtimeWidget({ error: { message: 'Trying again.', retryable: true }, failedPolls: 1, waitForData: true }));
        vi.advanceTimersByTime(60 * 1000);
        expect(mocks.fetch).not.toHaveBeenCalled();
        cleanup?.();
    } finally {
        vi.useRealTimers();
    }
});
