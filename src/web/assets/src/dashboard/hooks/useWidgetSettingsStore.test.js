import { expect, it, vi } from 'vitest';

vi.mock('@utils', () => ({ api: { get: vi.fn() } }));

import useAppStore from './useAppStore';
import useWidgetSettingsStore from './useWidgetSettingsStore';

const TABLE = 'verbb\\metrix\\widgets\\Table';
const REALTIME = 'verbb\\metrix\\widgets\\Realtime';

it('gates widget settings by the capabilities of a disabled source a widget is saved with', () => {
    useAppStore.setState({
        sources: [{ label: 'Umami', value: 'umami', capabilities: { realtime: true, dimensions: true } }],
        unavailableSources: [{ label: 'Events (disabled)', value: 'events', capabilities: { realtime: false, dimensions: false } }],
    });

    useWidgetSettingsStore.getState().loadSettings([{
        type: TABLE,
        schema: [{ type: 'text', name: 'title' }, { type: 'combobox', name: 'dimension' }, { type: 'select', name: 'limit' }],
    }]);

    const { getSettingsByType } = useWidgetSettingsStore.getState();

    expect(getSettingsByType(TABLE, 'events').map((field) => field.name)).toEqual(['title']);
    expect(getSettingsByType(TABLE, 'umami').map((field) => field.name)).toEqual(['title', 'dimension', 'limit']);
});

it('keeps every chart type for a missing source, whose capabilities are unknown', () => {
    useAppStore.setState({
        sources: [{ label: 'Umami', value: 'umami', capabilities: { realtime: false, dimensions: true } }],
        unavailableSources: [{ label: 'Gone (unavailable)', value: 'gone' }],
    });

    const typeOptions = [{ label: 'Line', value: 'verbb\\metrix\\widgets\\Line' }, { label: 'Realtime', value: REALTIME }];

    useWidgetSettingsStore.getState().loadSettings([{
        type: REALTIME,
        schema: [{ type: 'select', name: 'type', capabilityFilter: true, options: typeOptions }],
    }]);

    const { getSettingsByType } = useWidgetSettingsStore.getState();
    const values = (source) => getSettingsByType(REALTIME, source)[0].options.map((option) => option.value);

    expect(values('gone')).toContain(REALTIME);
    expect(values('umami')).not.toContain(REALTIME);
});
