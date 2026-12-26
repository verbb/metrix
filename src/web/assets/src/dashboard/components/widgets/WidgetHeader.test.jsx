import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import {
    beforeEach, describe, expect, it, vi,
} from 'vitest';

const context = vi.hoisted(() => ({
    canManageViewLayouts: true,
    globalPeriod: 'last7days',
    periodOptions: [],
}));

vi.mock('@verbb/plugin-kit-react/components/Button', () => ({
    Button: ({ children }) => <button>{children}</button>,
}));
vi.mock('@verbb/plugin-kit-react/components/Dialog', () => ({
    Dialog: ({ children }) => <div>{children}</div>,
}));
vi.mock('@verbb/plugin-kit-react/components/DropdownMenu', () => ({
    DropdownItem: ({ children }) => <div>{children}</div>,
    DropdownMenu: ({ children }) => <div>{children}</div>,
    DropdownSeparator: () => <hr />,
}));
vi.mock('@verbb/plugin-kit-react/components/Icon', () => ({
    Icon: () => null,
}));
vi.mock('@components/GroupedPeriodSelect', () => ({
    GroupedPeriodSelect: ({ periodOptions, value }) => (
        <div>
            <div>Widget date range: {periodOptions.flat().find((option) => option.value === value)?.label}</div>
            <div>Can’t be picked: {periodOptions.flat().filter((option) => option.disabled === true).map((option) => option.label).join(', ')}</div>
        </div>
    ),
}));
vi.mock('@components/WidthPicker', () => ({
    WidthPicker: () => <div>Width picker</div>,
}));
vi.mock('@dashboard/hooks/useAppStore', () => ({
    default: (selector) => selector(context),
}));
vi.mock('@dashboard/hooks/useWidgetStore', () => ({
    default: (selector) => selector({
        duplicateWidget: vi.fn(),
        updateWidget: vi.fn(),
        removeWidget: vi.fn(),
        refreshWidgetData: vi.fn(),
    }),
}));
vi.mock('@dashboard/hooks/useWidgetSettingsStore', () => ({
    default: (selector) => selector({
        getSettingsByType: () => [{ name: 'period' }],
    }),
}));
vi.mock('@utils/dashboardPeriod', () => ({
    widgetInheritsDashboardPeriod: (candidate) => candidate.data.inheritPeriod === true,
}));

import { WidgetHeader } from './WidgetHeader.jsx';

const widget = {
    __id: 'widget-1',
    chartData: {},
    data: {
        type: 'counter',
        source: 'analytics',
        metricLabel: 'Visitors',
        period: 'last30days',
        width: 1,
    },
};

beforeEach(() => {
    globalThis.React = React;
    globalThis.Craft = { t: (_category, message) => message };
});

it('keeps refresh available but hides shared layout actions from view-only users', () => {
    context.canManageViewLayouts = false;
    const html = renderToStaticMarkup(<WidgetHeader widget={widget} />);

    expect(html).toContain('Refresh')
        .not.toContain('Settings')
        .not.toContain('Duplicate')
        .not.toContain('Column Size')
        .not.toContain('Delete')
        .not.toContain('Widget date range');
});

it('shows shared layout actions to view layout managers', () => {
    context.canManageViewLayouts = true;
    const html = renderToStaticMarkup(<WidgetHeader widget={widget} />);

    expect(html).toContain('Refresh')
        .toContain('Settings')
        .toContain('Duplicate')
        .toContain('Column Size')
        .toContain('Delete')
        .toContain('Widget date range');
});

describe('the date range picker', () => {
    const enabled = [[{ label: 'Today', value: 'today' }], [{ label: 'Last 7 Days', value: 'last7days' }]];
    const render = (data) => renderToStaticMarkup(<WidgetHeader widget={{ ...widget, data: { ...widget.data, ...data } }} />);
    const picker = (data) => render(data).match(/Widget date range: ([^<]*)</)[1];
    const disabledOptions = (data) => render(data).match(/Can’t be picked: ([^<]*)</)[1];

    beforeEach(() => {
        context.canManageViewLayouts = true;
        context.periodOptions = enabled;
        context.globalPeriod = null;
        globalThis.Craft.t = (_category, message, params = {}) => message.replace('{name}', params.name);
    });

    it.each([
        ['has its own period', false],
        ['follows the dashboard', true],
    ])('names a period that has been turned off when the widget %s', (_label, inheritPeriod) => {
        expect(picker({ period: 'last30days', periodLabel: 'Last 30 Days', inheritPeriod })).toBe('Last 30 Days (disabled)');
    });

    it('only disables the period that has been turned off', () => {
        expect(disabledOptions({ period: 'last30days', periodLabel: 'Last 30 Days' })).toBe('Last 30 Days (disabled)');
        expect(disabledOptions({ period: 'last7days', periodLabel: 'Last 7 Days' })).toBe('');
    });

    it('names an enabled period as it is', () => {
        expect(picker({ period: 'last7days', periodLabel: 'Last 7 Days' })).toBe('Last 7 Days');
    });

    it('names the dashboard range while the widget follows it', () => {
        context.globalPeriod = 'today';

        expect(picker({ period: 'last30days', periodLabel: 'Last 30 Days', inheritPeriod: true })).toBe('Today');
    });
});
