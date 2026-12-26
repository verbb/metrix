import { beforeEach, describe, expect, it, vi } from 'vitest';

const { getMock, postMock } = vi.hoisted(() => ({
    getMock: vi.fn(),
    postMock: vi.fn(),
}));

vi.mock('@utils', async() => ({
    api: {
        get: getMock,
        post: postMock,
    },
    getWidgetFetchFaceMessage: (_error, { retrying = false } = {}) => (retrying ? 'Trying again.' : 'Unable to fetch widget data.'),
    isRetryableWidgetFetchError: (await vi.importActual('../../utils/widgetError.js')).isRetryableWidgetFetchError,
}));

import useWidgetStore from './useWidgetStore.js';
import useAppStore from './useAppStore.js';

describe('useWidgetStore duplicate lifecycle', () => {
    beforeEach(() => {
        vi.restoreAllMocks();
        getMock.mockReset();
        postMock.mockReset();
        useWidgetStore.setState({ widgets: [], fetchGeneration: 0 });
        globalThis.Craft = {
            t: (_category, message) => message,
            cp: { displayError: vi.fn(), displayNotice: vi.fn() },
        };
        vi.spyOn(console, 'error').mockImplementation(() => {});
    });

    it('fetches chart data and clears loading after duplicating a widget', async() => {
        const original = {
            __id: 'original',
            component: 'Chart',
            data: { id: 10, type: 'line', title: 'Revenue' },
            chartData: { labels: ['old'] },
            loading: false,
            waitForData: false,
        };
        useWidgetStore.setState({ widgets: [original] });
        postMock.mockResolvedValue({ data: { id: 11, title: 'Revenue copy' } });
        getMock.mockResolvedValue({ data: { labels: ['new'], datasets: [] } });

        await useWidgetStore.getState().duplicateWidget(original);

        expect(postMock).toHaveBeenCalledWith('duplicate-widget', { id: 10 });
        expect(getMock).toHaveBeenCalledWith('widget-data', { id: 11 });

        const duplicate = useWidgetStore.getState().widgets[1];
        expect(duplicate.data.id).toBe(11);
        expect(duplicate.chartData.labels).toEqual(['new']);
        expect(duplicate.loading).toBe(false);
        expect(duplicate.waitForData).toBe(false);
    });

    it('does not put the original figures on a duplicate, which can have another chart type', async() => {
        const original = { __id: 'original', data: { id: 10, type: 'Realtime' }, chartData: { rows: [[5]] } };
        useWidgetStore.setState({ widgets: [original] });
        // The type was changed somewhere else since this page got the widget.
        postMock.mockResolvedValue({ data: { id: 11, type: 'Line' } });
        getMock.mockResolvedValue({ data: { rows: [['2026-11-26', 120]] } });
        const seen = [];
        const unsubscribe = useWidgetStore.subscribe(({ widgets: [, duplicate] }) => seen.push([duplicate.data.type, duplicate.chartData]));

        await useWidgetStore.getState().duplicateWidget(original);
        unsubscribe();

        expect(seen.at(0)).toEqual(['Realtime', null]);
        expect(seen.filter(([type, chartData]) => type === 'Line' && chartData).at(-1)[1]).toEqual({ rows: [['2026-11-26', 120]] });
        expect(seen.some(([, chartData]) => chartData === original.chartData)).toBe(false);
    });

    it.each([false, true])('removes a failed duplicate placeholder without disturbing another view (%s)', async(navigate) => {
        const original = { __id: 'original', data: { id: 10 } };
        useWidgetStore.setState({ widgets: [original] });
        let fail;
        postMock.mockImplementationOnce(() => new Promise((_resolve, reject) => { fail = reject; }));
        const pending = useWidgetStore.getState().duplicateWidget(original);
        expect(useWidgetStore.getState().widgets).toHaveLength(2);
        if (navigate) {
            useWidgetStore.getState().clearWidgets();
            useWidgetStore.getState().addWidget({ __id: 'other', data: { id: 20 } });
        }
        fail(new Error('offline'));
        await pending;

        expect(useWidgetStore.getState().widgets.map(widget => widget.data.id)).toEqual(navigate ? [20] : [10]);
        if (navigate) {
            expect(Craft.cp.displayError).not.toHaveBeenCalled();
        } else {
            expect(Craft.cp.displayError).toHaveBeenCalledWith('Failed to duplicate widget. Please try again.');
        }
    });

    it('rolls back an optimistic widget edit when saving fails', async() => {
        const original = {
            __id: 'original',
            data: { id: 10, width: 1 },
            loading: false,
        };
        useWidgetStore.setState({ widgets: [original] });
        postMock.mockRejectedValue(new Error('offline'));

        await useWidgetStore.getState().updateWidget(original, { width: 2 }, false);

        const widget = useWidgetStore.getState().widgets[0];
        expect(widget.data.width).toBe(1);
        expect(widget.loading).toBe(false);
        expect(widget.error.message).toBe('Failed to update widget. Please try again.');
    });

    it.each([[true, true], [true, false], [false, true], [false, false]])(
        'persists overlapping edits in order and rolls back to confirmed data (%s, %s)',
        async(firstSucceeds, secondSucceeds) => {
            const original = { __id: 'original', data: { id: 10, width: 1 } };
            useWidgetStore.setState({ widgets: [original] });
            let finishFirst;
            let persistedWidth = 1;
            postMock.mockImplementationOnce(() => new Promise((resolve, reject) => {
                finishFirst = () => {
                    if (firstSucceeds) {
                        persistedWidth = 2;
                        resolve({ data: { id: 10, width: persistedWidth } });
                    } else {
                        reject(new Error('first failed'));
                    }
                };
            }));
            postMock.mockImplementationOnce(async() => {
                if (!secondSucceeds) {
                    throw new Error('second failed');
                }
                persistedWidth = 3;
                return { data: { id: 10, width: persistedWidth } };
            });
            const older = useWidgetStore.getState().updateWidget(original, { width: 2 }, false);
            await Promise.resolve();
            const newer = useWidgetStore.getState().updateWidget(original, { width: 3 }, false);
            await Promise.resolve();
            const simultaneous = postMock.mock.calls.length;
            finishFirst();
            await Promise.all([older, newer]);

            const expected = secondSucceeds ? 3 : (firstSucceeds ? 2 : 1);
            expect(simultaneous).toBe(1);
            expect(persistedWidth).toBe(expected);
            expect(useWidgetStore.getState().widgets[0].data.width).toBe(expected);
            expect(useWidgetStore.getState().widgets[0].waitForData).toBe(false);
        },
    );

    it('still fetches a changed period when a width edit follows it', async() => {
        const original = { __id: 'original', data: { id: 10, width: 1, period: 'old' } };
        useWidgetStore.setState({ widgets: [original] });
        let finish;
        postMock.mockImplementationOnce(() => new Promise((resolve) => { finish = resolve; }));
        postMock.mockResolvedValueOnce({ data: { id: 10, width: 3, period: 'new' } });
        getMock.mockResolvedValue({ data: { total: 42 } });
        const older = useWidgetStore.getState().updateWidget(original, { period: 'new' });
        await Promise.resolve();
        const newer = useWidgetStore.getState().updateWidget(original, { width: 3 }, false);
        finish({ data: { id: 10, width: 1, period: 'new' } });
        await Promise.all([older, newer]);
        await Promise.resolve();

        const current = useWidgetStore.getState().widgets[0];
        expect(current.data).toMatchObject({ width: 3, period: 'new' });
        expect(current.chartData).toEqual({ total: 42 });
        expect(current.waitForData).toBe(false);
    });

    it.each([
        ['metric', { metric: 'visitors' }, { rows: [['/', 4321]] }],
        ['chart type', { type: 'verbb\\metrix\\widgets\\Counter' }, null],
    ])('loads the figures again when a width save returns a %s changed somewhere else', async(_label, change, chartDataWhileLoading) => {
        Craft.Metrix = { Config: { getRegisteredWidget: () => null } };
        const data = { id: 10, type: 'verbb\\metrix\\widgets\\Table', metric: 'pageviews', width: '1' };
        const original = { __id: 'original', data, chartData: { rows: [['/', 4321]] } };
        useWidgetStore.setState({ widgets: [original] });
        postMock.mockResolvedValue({ data: { ...data, ...change, width: '2' } });
        let answer;
        getMock.mockImplementationOnce(() => new Promise((resolve) => { answer = resolve; }));

        await useWidgetStore.getState().updateWidget(original, { width: 2 }, false);

        let current = useWidgetStore.getState().widgets[0];
        expect(current.data).toEqual({ ...data, ...change, width: '2' });
        expect(current.loading).toBe(true);
        expect(current.chartData).toEqual(chartDataWhileLoading);

        answer({ data: { rows: [[12]] } });
        await vi.waitFor(() => expect(useWidgetStore.getState().widgets[0].loading).toBe(false));
        current = useWidgetStore.getState().widgets[0];
        expect(current.chartData).toEqual({ rows: [[12]] });
        expect(getMock).toHaveBeenCalledOnce();
    });

    it('clears the figures of another chart type when a later width save fails', async() => {
        Craft.Metrix = { Config: { getRegisteredWidget: () => null } };
        const data = { id: 10, type: 'verbb\\metrix\\widgets\\Realtime', width: '1' };
        const original = { __id: 'original', data, chartData: { rows: [[5]] } };
        useWidgetStore.setState({ widgets: [original] });
        // The first save returns the type chosen somewhere else, and the second takes over before it's shown.
        postMock.mockResolvedValueOnce({ data: { ...data, type: 'verbb\\metrix\\widgets\\Line', width: '2' } }).mockRejectedValueOnce(new Error('offline'));
        const { updateWidget } = useWidgetStore.getState();

        await Promise.all([2, 3].map((width) => updateWidget(original, { width }, false)));

        const current = useWidgetStore.getState().widgets[0];
        expect(current.data).toMatchObject({ type: 'verbb\\metrix\\widgets\\Line', width: '2' });
        expect(current.component.meta.name).toBe('Line');
        expect(current.chartData).toBeNull();
        expect(current.error.message).toBe('Failed to update widget. Please try again.');
    });

    it('sends no data request when a width save only changes the width', async() => {
        const data = { id: 10, type: 'Table', metric: 'pageviews', width: '1' };
        const original = { __id: 'original', data, chartData: { rows: [['/', 4321]] } };
        useWidgetStore.setState({ widgets: [original] });
        postMock.mockResolvedValue({ data: { ...data, width: '2' } });

        await useWidgetStore.getState().updateWidget(original, { width: 2 }, false);

        expect(useWidgetStore.getState().widgets[0].chartData).toBe(original.chartData);
        expect(getMock).not.toHaveBeenCalled();
    });

    it('restores widget order when persistence fails', async() => {
        const first = { __id: 'first', data: { id: 10 } };
        const second = { __id: 'second', data: { id: 11 } };
        useWidgetStore.setState({ widgets: [first, second] });
        postMock.mockRejectedValue(new Error('offline'));

        await useWidgetStore.getState().reorderWidgets(first, second);

        expect(useWidgetStore.getState().widgets.map((widget) => widget.__id)).toEqual(['first', 'second']);
        expect(Craft.cp.displayError).toHaveBeenCalledWith('Failed to save widget order. Please try again.');
    });

    it('does not restore an old view after its reorder fails', async() => {
        const first = { __id: 'first', data: { id: 10 } };
        const second = { __id: 'second', data: { id: 11 } };
        useWidgetStore.setState({ widgets: [first, second] });
        useAppStore.setState({ currentView: 'old' });
        let reject;
        postMock.mockImplementationOnce(() => new Promise((_resolve, fail) => { reject = fail; }));
        const pending = useWidgetStore.getState().reorderWidgets(first, second);
        await Promise.resolve();
        useAppStore.setState({ currentView: 'new' });
        useWidgetStore.getState().clearWidgets();
        const current = { __id: 'current', data: { title: 'New view' } };
        useWidgetStore.getState().addWidget(current);
        reject(new Error('offline'));
        await pending;

        expect(useWidgetStore.getState().widgets.map((widget) => widget.data.title)).toEqual(['New view']);
        expect(Craft.cp.displayError).not.toHaveBeenCalled();
    });

    it('preserves fresh widget data while restoring a failed order', async() => {
        const first = { __id: 'first', data: { id: 10 } };
        const second = { __id: 'second', data: { id: 11 } };
        useWidgetStore.setState({ widgets: [first, second] });
        let reject;
        postMock.mockImplementationOnce(() => new Promise((_resolve, fail) => { reject = fail; }));
        const pending = useWidgetStore.getState().reorderWidgets(first, second);
        await Promise.resolve();
        useWidgetStore.getState().updateWidgetState(first, { chartData: { total: 42 } });
        reject(new Error('offline'));
        await pending;

        expect(useWidgetStore.getState().widgets.map((widget) => widget.__id)).toEqual(['first', 'second']);
        expect(useWidgetStore.getState().widgets[0].chartData.total).toBe(42);
    });

    it('serializes overlapping orders and restores the last saved order on failure', async() => {
        const first = { __id: 'first', data: { id: 10 } };
        const second = { __id: 'second', data: { id: 11 } };
        useWidgetStore.setState({ widgets: [first, second] });
        let finish;
        postMock.mockImplementationOnce(() => new Promise((resolve) => { finish = resolve; }));
        postMock.mockRejectedValueOnce(new Error('offline'));
        const older = useWidgetStore.getState().reorderWidgets(first, second);
        await Promise.resolve();
        const newer = useWidgetStore.getState().reorderWidgets(second, first);
        await Promise.resolve();
        const simultaneous = postMock.mock.calls.length;
        finish({});
        await Promise.all([older, newer]);

        expect(simultaneous).toBe(1);
        expect(postMock.mock.calls.map((call) => call[1].ids)).toEqual([[11, 10], [10, 11]]);
        expect(useWidgetStore.getState().widgets.map((widget) => widget.__id)).toEqual(['second', 'first']);
    });

    it.each([false, true])('keeps the newest widget response when an older request finishes last (dashboard: %s)', async(dashboard) => {
        const widget = { __id: 'first', data: { id: 10 } };
        useWidgetStore.setState({ widgets: [widget] });
        let resolveOld;
        getMock.mockImplementationOnce(() => new Promise((resolve) => { resolveOld = resolve; }));
        postMock.mockResolvedValueOnce({ data: { total: 25 } });

        const oldRequest = dashboard
            ? useWidgetStore.getState().fetchAllWidgetData()
            : useWidgetStore.getState().fetchWidgetData('first');
        await useWidgetStore.getState().refreshWidgetData('first');
        resolveOld({ data: { total: 10 } });
        await oldRequest;

        expect(postMock).toHaveBeenCalledWith('widget-data', { id: 10, refresh: true });
        expect(useWidgetStore.getState().widgets[0].chartData.total).toBe(25);
        expect(useWidgetStore.getState().widgets[0].waitForData).toBe(false);
    });

    it('keeps the current data when a refresh is throttled', async() => {
        const message = 'This widget was refreshed recently. Please wait before refreshing it again.';
        const widget = { __id: 'first', data: { id: 10 }, chartData: { total: 25 }, loading: false, waitForData: false };
        useWidgetStore.setState({ widgets: [widget] });
        postMock.mockRejectedValueOnce({ response: { status: 429, data: { message } } });

        await useWidgetStore.getState().refreshWidgetData('first');

        const current = useWidgetStore.getState().widgets[0];
        expect(current.chartData).toEqual({ total: 25 });
        expect(current.error).toBeNull();
        expect(current.loading).toBe(false);
        expect(current.waitForData).toBe(false);
        expect(Craft.cp.displayNotice).toHaveBeenCalledWith(message);
    });

    it('still shows other refresh failures on the widget', async() => {
        const widget = { __id: 'first', data: { id: 10 }, chartData: { total: 25 } };
        useWidgetStore.setState({ widgets: [widget] });
        postMock.mockRejectedValueOnce({ response: { status: 500, data: { message: 'Provider error' } } });

        await useWidgetStore.getState().refreshWidgetData('first');

        expect(useWidgetStore.getState().widgets[0].error.message).toBe('Unable to fetch widget data.');
        expect(Craft.cp.displayNotice).not.toHaveBeenCalled();
    });

    it('loads the new date range again when the width changes after it failed', async() => {
        const old = { rows: [[42]] };
        useWidgetStore.setState({ widgets: [{ __id: 'first', data: { id: 10, width: '1' }, chartData: old }] });
        getMock.mockRejectedValueOnce(new Error('provider down')).mockResolvedValueOnce({ data: { rows: [[7]] } });
        postMock.mockResolvedValue({ data: { id: 10, width: '2' } });
        const { fetchAllWidgetData, updateWidget } = useWidgetStore.getState();
        await fetchAllWidgetData();
        expect(useWidgetStore.getState().widgets[0]).toMatchObject({ chartData: old, error: { message: 'Unable to fetch widget data.' } });

        // The old figures are only drawn when nothing is loading and there's no error.
        const shown = [];
        const unsubscribe = useWidgetStore.subscribe(({ widgets: [widget] }) => {
            if (!widget.loading && !widget.error) {
                shown.push(widget.chartData.rows);
            }
        });
        await updateWidget(useWidgetStore.getState().widgets[0], { width: 2 }, false);
        await vi.waitFor(() => expect(useWidgetStore.getState().widgets[0].loading).toBe(false));
        unsubscribe();

        expect(shown).toEqual([[[7]]]);
        expect(getMock).toHaveBeenCalledTimes(2);
    });

    it('leaves a running load alone when the width changes', async() => {
        useWidgetStore.setState({ widgets: [{ __id: 'first', data: { id: 10, width: '1' }, chartData: { rows: [[42]] } }] });
        let answer;
        getMock.mockImplementationOnce(() => new Promise((resolve) => { answer = resolve; }));
        postMock.mockResolvedValue({ data: { id: 10, width: '2' } });
        const pending = useWidgetStore.getState().fetchAllWidgetData();

        await useWidgetStore.getState().updateWidget(useWidgetStore.getState().widgets[0], { width: 2 }, false);
        expect(useWidgetStore.getState().widgets[0]).toMatchObject({ data: { width: '2' }, loading: true, waitForData: true });

        answer({ data: { rows: [[7]] } });
        await pending;
        expect(useWidgetStore.getState().widgets[0]).toMatchObject({ chartData: { rows: [[7]] }, loading: false, waitForData: false });
        expect(getMock).toHaveBeenCalledOnce();
    });
});

describe('useWidgetStore realtime retries', () => {
    const realtime = 'verbb\\metrix\\widgets\\Realtime';

    beforeEach(() => {
        getMock.mockReset();
        postMock.mockReset();
        useWidgetStore.setState({ widgets: [], fetchGeneration: 0 });
        globalThis.Craft = {
            t: (_category, message) => message,
            cp: { displayError: vi.fn(), displayNotice: vi.fn() },
        };
    });

    it.each([
        ['a dropped connection', { request: {} }],
        ['a server error', { response: { status: 500, data: {} } }],
        ['a provider outage', { response: { status: 400, data: { retryable: true, message: 'Provider down' } } }],
        ['a rate limit', { response: { status: 429, data: {} } }],
    ])('marks a realtime widget to try again after %s', async(_label, failure) => {
        useWidgetStore.setState({ widgets: [{ __id: 'rt', data: { id: 5, type: realtime }, chartData: { rows: [[3]] } }] });
        getMock.mockRejectedValueOnce(failure);

        await useWidgetStore.getState().fetchWidgetData('rt');

        const widget = useWidgetStore.getState().widgets[0];
        expect(widget.error).toMatchObject({ retryable: true, message: 'Trying again.' });
        expect(widget.failedPolls).toBe(1);
        expect(widget.waitForData).toBe(false);
    });

    it('stops a realtime widget after a failure that would repeat', async() => {
        useWidgetStore.setState({ widgets: [{ __id: 'rt', data: { id: 5, type: realtime }, failedPolls: 2 }] });
        getMock.mockRejectedValueOnce({ response: { status: 400, data: { message: 'This source does not support realtime data.' } } });

        await useWidgetStore.getState().fetchWidgetData('rt');

        const widget = useWidgetStore.getState().widgets[0];
        expect(widget.error).toMatchObject({ retryable: false, message: 'Unable to fetch widget data.' });
        expect(widget.failedPolls).toBe(0);
    });

    it('leaves other widget types to a manual refresh', async() => {
        useWidgetStore.setState({ widgets: [{ __id: 'line', data: { id: 6, type: 'verbb\\metrix\\widgets\\Line' } }] });
        getMock.mockRejectedValueOnce({ response: { status: 400, data: { retryable: true } } });

        await useWidgetStore.getState().fetchWidgetData('line');

        expect(useWidgetStore.getState().widgets[0].error).toMatchObject({ retryable: false, message: 'Unable to fetch widget data.' });
    });

    it('keeps the latest error on screen while trying again, and clears it once a poll succeeds', async() => {
        const firstError = { message: 'Trying again.', error: { request: {} }, retryable: true };
        useWidgetStore.setState({ widgets: [{ __id: 'rt', data: { id: 5, type: realtime }, error: firstError, failedPolls: 1 }] });

        let fail;
        getMock.mockImplementationOnce(() => new Promise((_resolve, reject) => { fail = reject; }));
        const pending = useWidgetStore.getState().fetchWidgetData('rt', { retry: true });

        let widget = useWidgetStore.getState().widgets[0];
        expect(widget.error).toBe(firstError);
        expect(widget.loading).toBeFalsy();
        expect(widget.waitForData).toBe(true);

        const providerError = { response: { status: 400, data: { retryable: true, message: 'Provider down' } } };
        fail(providerError);
        await pending;

        widget = useWidgetStore.getState().widgets[0];
        expect(widget.error.error).toBe(providerError);
        expect(widget.failedPolls).toBe(2);

        getMock.mockResolvedValueOnce({ data: { rows: [[7]] } });
        await useWidgetStore.getState().fetchWidgetData('rt', { retry: true });

        widget = useWidgetStore.getState().widgets[0];
        expect(widget.error).toBeNull();
        expect(widget.failedPolls).toBe(0);
        expect(widget.chartData).toEqual({ rows: [[7]] });
    });
});

describe('useWidgetStore widgets edited somewhere else', () => {
    const type = (name) => `verbb\\metrix\\widgets\\${name}`;
    const loaded = { id: 5, type: type('Realtime'), displayTitle: 'Active users', inheritPeriod: true, width: '2', settingsKey: 'old' };
    const current = () => useWidgetStore.getState().widgets[0];

    beforeEach(() => {
        getMock.mockReset();
        postMock.mockReset();
        useAppStore.setState({ globalPeriod: null });
        useWidgetStore.setState({ widgets: [{ __id: 'w', component: 'Old', data: loaded, chartData: { rows: [[5]] } }], fetchGeneration: 0 });
        globalThis.Craft = {
            t: (_category, message) => message,
            Metrix: { Config: { getRegisteredWidget: () => null } },
        };
    });

    it('sends the key of the settings on screen, and keeps them when they are still current', async() => {
        const { component } = current();
        getMock.mockResolvedValueOnce({ data: { rows: [[7]] } });

        await useWidgetStore.getState().fetchWidgetData('w');

        expect(getMock).toHaveBeenCalledExactlyOnceWith('widget-data', { id: 5, settingsKey: 'old' });
        expect(current().data).toBe(loaded);
        expect(current().component).toBe(component);
        expect(current().chartData).toEqual({ rows: [[7]] });
    });

    it('takes the new settings together with their figures, but keeps the width', async() => {
        const edited = { ...loaded, type: type('Line'), displayTitle: 'Page views', width: '1', settingsKey: 'new' };
        const rows = [['2026-11-26', 120]];
        getMock.mockResolvedValue({ data: { rows, _widget: edited } });
        const seen = [];
        const unsubscribe = useWidgetStore.subscribe(({ widgets: [widget] }) => seen.push([widget.data.type, widget.chartData.rows]));

        await useWidgetStore.getState().fetchWidgetData('w');
        unsubscribe();

        expect(getMock).toHaveBeenCalledOnce();
        expect(current().data).toEqual({ ...edited, width: '2' });
        expect(current().component.meta.name).toBe('Line');
        // The new type never appears with the old rows, which can crash a chart.
        expect(seen).toEqual([[type('Realtime'), [[5]]], [type('Line'), rows]]);

        // The next request sends the new key, so the server has nothing more to add.
        getMock.mockResolvedValueOnce({ data: { rows } });
        await useWidgetStore.getState().fetchWidgetData('w');
        expect(getMock).toHaveBeenLastCalledWith('widget-data', { id: 5, settingsKey: 'new' });
    });

    it('asks once more for the dashboard date range when the new settings follow it', async() => {
        const edited = { ...loaded, type: type('Counter'), inheritPeriod: true, settingsKey: 'new' };
        useAppStore.setState({ globalPeriod: 'Today' });
        useWidgetStore.setState({ widgets: [{ __id: 'w', data: { ...loaded, type: type('Counter'), period: 'Last30Days', inheritPeriod: false } }] });
        // Even if every answer said the widget was edited, the second is the last.
        getMock.mockResolvedValueOnce({ data: { rows: [[4321]], _widget: edited } }).mockResolvedValue({ data: { rows: [[12]], _widget: edited } });

        await useWidgetStore.getState().fetchWidgetData('w');

        expect(getMock.mock.calls.map(([, params]) => params)).toEqual([
            { id: 5, settingsKey: 'old' },
            { id: 5, settingsKey: 'new', globalPeriod: 'Today' },
        ]);
        expect(current().chartData.rows).toEqual([[12]]);
        expect(current().loading).toBe(false);
    });

    describe('while the settings dialog is open', () => {
        const edited = { ...loaded, type: type('Line'), displayTitle: 'Page views', settingsKey: 'new' };
        const answer = { data: { rows: [['2026-11-26', 120]], _widget: edited } };
        const setSettingsOpen = (isOpen) => useWidgetStore.getState().setSettingsOpen('w', isOpen);
        const open = (widget) => {
            useWidgetStore.setState({ widgets: [{ __id: 'w', chartData: { rows: [[5]] }, ...widget }] });
            setSettingsOpen(true);
        };

        it.each([
            ['a Realtime poll', 'Realtime', {}],
            ['a refresh', 'Table', { refresh: true }],
        ])('keeps the old settings and figures after %s, and loads both once it closes', async(_label, name, options) => {
            const data = { ...loaded, type: type(name) };
            open({ data });
            getMock.mockResolvedValue(answer);
            postMock.mockResolvedValue(answer);

            // The widget can go on polling, and the dialog stays open each time.
            for (let i = 0; i < 2; i++) {
                await useWidgetStore.getState().fetchWidgetData('w', options);
                expect(current()).toMatchObject({ data, chartData: { rows: [[5]] }, loading: false, waitForData: false });
            }

            getMock.mockClear();
            setSettingsOpen(false);
            await vi.waitFor(() => expect(current().loading).toBe(false));

            expect(getMock).toHaveBeenCalledExactlyOnceWith('widget-data', { id: 5, settingsKey: 'old' });
            expect(current().data).toEqual(edited);
            expect(current().chartData.rows).toEqual([['2026-11-26', 120]]);
        });

        it('stays loading when the figures it has are for another date range', async() => {
            open({ data: { ...loaded, type: type('Table') } });
            getMock.mockResolvedValue(answer);

            await useWidgetStore.getState().fetchWidgetData('w');
            // Waiting, so the chart doesn't ask again and again while the dialog is open.
            expect(current()).toMatchObject({ data: { settingsKey: 'old' }, loading: true, waitForData: true });

            setSettingsOpen(false);
            await vi.waitFor(() => expect(current().loading).toBe(false));
            expect(getMock).toHaveBeenCalledTimes(2);
            expect(current().data).toEqual(edited);
        });

        it('leaves loading to the chart after the dialog is saved', async() => {
            open({ data: loaded });
            getMock.mockResolvedValue(answer);
            await useWidgetStore.getState().fetchWidgetData('w');
            getMock.mockClear();

            useWidgetStore.getState().updateWidgetState(current(), { data: { ...loaded, settingsKey: 'saved' }, chartData: null });
            setSettingsOpen(false);

            expect(getMock).not.toHaveBeenCalled();
        });

        it('sends nothing when it closes and the widget was not edited', async() => {
            open({ data: loaded });
            getMock.mockResolvedValue({ data: { rows: [[7]] } });
            await useWidgetStore.getState().fetchWidgetData('w');
            setSettingsOpen(false);

            expect(getMock).toHaveBeenCalledOnce();
            expect(current().chartData).toEqual({ rows: [[7]] });
        });
    });
});
