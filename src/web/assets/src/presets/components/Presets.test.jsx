import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, expect, it, vi } from 'vitest';

const state = vi.hoisted(() => ({ setWidgets: vi.fn(), handleRef: () => {} }));
vi.mock('react', async(importOriginal) => ({
    ...await importOriginal(),
    useState: (value) => [value, state.setWidgets],
    useEffect: () => {},
}));
vi.mock('@dnd-kit/core', () => ({
    DndContext: 'dnd-context', closestCenter: vi.fn(), useSensor: vi.fn(), useSensors: vi.fn(), PointerSensor: {}, KeyboardSensor: {},
}));
vi.mock('@dnd-kit/sortable', async(importOriginal) => ({
    ...await importOriginal(),
    useSortable: () => ({ attributes: {}, listeners: {}, setNodeRef: () => {}, setActivatorNodeRef: state.handleRef, transform: null }),
}));
vi.mock('@verbb/plugin-kit-react/components/Button', () => ({ Button: 'button' }));
vi.mock('@verbb/plugin-kit-react/components/Dialog', () => ({ Dialog: 'dialog' }));
vi.mock('@verbb/plugin-kit-react/components/Icon', () => ({ Icon: 'span' }));
vi.mock('@components/WidthPicker', () => ({ WidthPicker: () => null }));
vi.mock('@presets/components/PresetNew', () => ({ PresetNew: () => null }));
vi.mock('@presets/components/PresetSettings', () => ({ PresetSettings: () => null }));
vi.mock('@utils', () => ({ cn: (...classes) => classes.join(' ') }));

import { Presets } from './Presets.jsx';

beforeEach(() => {
    vi.clearAllMocks();
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };
});

it('leaves preset widgets unchanged when a drag ends outside the list', () => {
    const tree = Presets({ widgets: [{ __id: 'first', data: {} }, { __id: 'second', data: {} }] });
    const findDrag = (node) => {
        if (!node || typeof node !== 'object') return null;
        if (node.props?.onDragEnd) return node.props.onDragEnd;
        return React.Children.toArray(node.props?.children).map(findDrag).find(Boolean);
    };

    const onDragEnd = findDrag(tree);
    expect(onDragEnd).toBeTypeOf('function');
    expect(() => onDragEnd({ active: { id: 'first' }, over: null })).not.toThrow();
    expect(state.setWidgets).not.toHaveBeenCalled();
});

// Without a registered handle, dnd-kit moves focus to the row's first button after a keyboard move.
it('registers the drag handle of each row', () => {
    const handles = [];
    const findHandles = (node) => {
        if (Array.isArray(node)) return node.forEach(findHandles);
        if (!node?.props) return undefined;
        if (node.props.dragHandleProps) return handles.push(node.props.dragHandleProps.ref);
        return findHandles(typeof node.type === 'function' && node.props.widget ? node.type(node.props) : node.props.children);
    };

    findHandles(Presets({ widgets: [{ __id: 'first', data: {} }, { __id: 'second', data: {} }] }));
    expect(handles).toEqual([state.handleRef, state.handleRef]);
});

it('renders an unavailable preset widget without discarding its saved data', () => {
    const widget = { __id: 'missing', component: null, data: {
        type: 'verbb\\metrix\\widgets\\MissingWidget', expectedType: 'modules\\MissingWidget',
        title: 'Retained widget', width: '1', settings: { customKey: 'retained' },
    } };
    const html = renderToStaticMarkup(React.createElement(Presets, { widgets: [widget] }));
    expect(html).toContain('Retained widget');
    expect(html).toContain('Widget type unavailable');
    expect(html).toContain('Remove Widget');
    expect(html).not.toContain('Edit Widget');
});
