import React, { act } from 'react';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({ get: vi.fn(), renders: {} }));

vi.mock('@utils', () => ({
    api: { get: mocks.get, post: vi.fn() },
    cn: (...classes) => classes.filter(Boolean).join(' '),
    getWidgetFetchFaceMessage: () => 'Unable to fetch widget data.',
}));
vi.mock('@utils/dashboardPeriod', () => ({ getWidgetDataParams: () => ({}) }));
vi.mock('@utils/store', () => ({ zustandHmrFix: () => {} }));
vi.mock('@dashboard/components/widgets/WidgetHeader', () => ({ WidgetHeader: () => null }));
vi.mock('@dashboard/components/widgets/WidgetLoading', () => ({ WidgetLoading: () => null }));
vi.mock('@dashboard/components/widgets/WidgetError', () => ({ WidgetError: () => null }));
vi.mock('@dashboard/components/widgets/WidgetEmpty', () => ({ WidgetEmpty: () => null }));
vi.mock('@utils/widgets', async() => {
    const { Widget } = await import('@dashboard/components/widgets/Widget');

    // Stands in for a chart widget: renderContent is where a chart rebuilds its data and redraws.
    const CountingWidget = (props) => {
        const renderContent = () => {
            mocks.renders[props.widget.data.id] = (mocks.renders[props.widget.data.id] ?? 0) + 1;
            return null;
        };

        return <Widget {...props} renderContent={renderContent} />;
    };

    return { getWidgetComponent: () => CountingWidget };
});

import { createRoot } from 'react-dom/client';

import { DashboardWidgets } from './DashboardWidgets.jsx';
import useAppStore from '@dashboard/hooks/useAppStore';
import useWidgetStore from '@dashboard/hooks/useWidgetStore';

const REALTIME = 'verbb\\metrix\\widgets\\Realtime';
const LINE = 'verbb\\metrix\\widgets\\Line';

// Just enough of the DOM for react-dom to mount and update a tree in Node, without a DOM test environment.
const createDocument = () => {
    let document = null;

    class Node {
        constructor(nodeType, nodeName) {
            this.nodeType = nodeType;
            this.nodeName = nodeName;
            this.childNodes = [];
            this.parentNode = null;
        }

        get ownerDocument() { return document; }
        get firstChild() { return this.childNodes[0] ?? null; }
        get lastChild() { return this.childNodes.at(-1) ?? null; }
        get nextSibling() {
            const siblings = this.parentNode?.childNodes ?? [];
            return siblings[siblings.indexOf(this) + 1] ?? null;
        }

        appendChild(child) { return this.insertBefore(child, null); }
        insertBefore(child, before) {
            child.parentNode?.removeChild(child);
            const index = before ? this.childNodes.indexOf(before) : -1;
            this.childNodes.splice(index === -1 ? this.childNodes.length : index, 0, child);
            child.parentNode = this;
            return child;
        }
        removeChild(child) {
            this.childNodes.splice(this.childNodes.indexOf(child), 1);
            child.parentNode = null;
            return child;
        }
        addEventListener() {}
        removeEventListener() {}
    }

    class Element extends Node {
        constructor(tagName) {
            super(1, tagName.toUpperCase());
            this.tagName = this.nodeName;
            this.attributes = {};
            this.style = { setProperty() {}, removeProperty() {} };
        }

        set textContent(value) { this.childNodes = [new Text(String(value))]; }
        setAttribute(name, value) { this.attributes[name] = String(value); }
        getAttribute(name) { return this.attributes[name] ?? null; }
        removeAttribute(name) { delete this.attributes[name]; }
    }

    class Text extends Node {
        constructor(value) {
            super(3, '#text');
            this.nodeValue = value;
        }
    }

    document = new Node(9, '#document');
    document.createElement = (tagName) => { return new Element(tagName); };
    document.createElementNS = (_namespace, tagName) => { return new Element(tagName); };
    document.createTextNode = (value) => { return new Text(value); };
    document.documentElement = document.appendChild(new Element('html'));
    document.body = document.documentElement.appendChild(new Element('body'));
    document.activeElement = document.body;

    return document;
};

let root;

const widget = (id, type = LINE) => {
    return {
        __id: `widget-${id}`,
        data: { id, type, width: '1' },
        chartData: { cols: [{ label: 'Visitors' }], rows: [[id]] },
        loading: false,
        waitForData: false,
        error: null,
    };
};

const renderDashboard = async(widgets) => {
    useWidgetStore.setState({ widgets, fetchGeneration: 0 });

    const Harness = () => {
        const current = useWidgetStore((state) => state.widgets);
        return <DashboardWidgets widgets={current} />;
    };

    root = createRoot(document.body.appendChild(document.createElement('div')));
    await act(async() => { root.render(<Harness />); });

    const counts = { ...mocks.renders };
    return () => {
        return Object.fromEntries(Object.entries(mocks.renders).map(([id, count]) => [id, count - (counts[id] ?? 0)]));
    };
};

beforeEach(() => {
    globalThis.React = React;
    globalThis.IS_REACT_ACT_ENVIRONMENT = true;
    globalThis.Craft = { t: (_category, message) => message };
    globalThis.document = createDocument();
    globalThis.window = globalThis;
    globalThis.HTMLIFrameElement = class {};
    mocks.renders = {};
    mocks.get.mockReset();
    useAppStore.setState({ realtimeInterval: 1000 });
});

afterEach(async() => {
    await act(async() => { root?.unmount(); });
    root = null;
    vi.useRealTimers();
    delete globalThis.window;
    delete globalThis.document;
    delete globalThis.HTMLIFrameElement;
});

it('re-renders only the widget whose data changed', async() => {
    const widgets = [widget(1), widget(2), widget(3), widget(4)];
    const rendersSince = await renderDashboard(widgets);

    await act(async() => {
        useWidgetStore.getState().updateWidgetState(widgets[1], { chartData: { cols: [{ label: 'Visitors' }], rows: [[20]] } });
    });

    expect(rendersSince()).toEqual({ 1: 0, 2: 1, 3: 0, 4: 0 });
});

it('re-renders only the realtime widget on each poll', async() => {
    vi.useFakeTimers();
    mocks.get.mockResolvedValue({ data: { cols: [{ label: 'Active users' }], rows: [[7]] } });

    const rendersSince = await renderDashboard([widget(1), widget(2), widget(3), widget(4, REALTIME)]);

    for (let poll = 0; poll < 3; poll++) {
        await act(async() => { await vi.advanceTimersByTimeAsync(1000); });
    }

    // Each poll updates the realtime widget twice (loading, then data).
    expect(mocks.get).toHaveBeenCalledTimes(3);
    expect(rendersSince()).toEqual({ 1: 0, 2: 0, 3: 0, 4: 6 });
});
