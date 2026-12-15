import { beforeEach, expect, it } from 'vitest';
import { applyWidgetFieldEffects } from './widgetFieldEffects';
import { buildWidgetSettingsDefaultValues, getSavedSelectOptions, withSavedSelectOptions } from './widgetSettingsSchema';

const LAST_7 = 'verbb\\metrix\\periods\\Last7Days';
const LAST_30 = 'verbb\\metrix\\periods\\Last30Days';
const TODAY = 'verbb\\metrix\\periods\\Today';

const schema = [
    {
        type: 'select',
        name: 'source',
        options: [
            { label: 'Umami', value: 'umami' },
            { label: 'Marketing site', value: 'marketing' },
        ],
    },
    { type: 'text', name: 'title' },
    { type: 'select', name: 'period', options: [{ label: 'Today', value: TODAY }, { label: 'Last 30 Days', value: LAST_30 }] },
    { type: 'combobox', name: 'metric' },
    { type: 'combobox', name: 'dimension' },
    { type: 'select', name: 'limit', options: ['5', '10', '25', '50', '100'].map((value) => ({ label: value, value })) },
];

const unavailableSources = [
    { label: 'Old site (disabled)', value: 'oldSite', capabilities: { realtime: false, dimensions: true } },
];

const saved = (values) => ({ source: 'umami', period: LAST_30, periodLabel: 'Last 30 Days', limit: 10, ...values });
const withSaved = (values, sources = unavailableSources) => withSavedSelectOptions(schema, values, getSavedSelectOptions(values, sources));
const optionsFor = (fields, name) => fields.find((field) => field.name === name).options;

// Plugin Kit's SelectField replaces a value that isn't among its options with the first option on mount.
const selectFieldValue = (field, value) => {
    if (value === undefined || value === null || value === '' || field.options.some((option) => String(option.value) === String(value))) {
        return value;
    }

    return field.options.find((option) => option.disabled !== true)?.value ?? '';
};

const openAndSave = (fields, widget, changes = {}) => {
    const values = buildWidgetSettingsDefaultValues(fields, widget);

    fields.filter((field) => field.type === 'select').forEach((field) => {
        values[field.name] = selectFieldValue(field, values[field.name]);
    });

    return applyWidgetFieldEffects(widget, { ...values, ...changes }, { rawSchema: fields }).updated;
};

beforeEach(() => {
    globalThis.Craft = { t: (_category, message, params = {}) => message.replace(/\{(\w+)\}/g, (_match, key) => params[key] ?? '') };
});

it('keeps a widget on a disabled source with its metric and dimension when editing its settings', () => {
    const widget = saved({ source: 'oldSite', title: 'Pages', metric: 'pageviews', dimension: 'page' });
    const fields = withSaved(widget);
    const sourceOptions = optionsFor(fields, 'source');

    expect(sourceOptions.map((option) => option.value)).toEqual(['umami', 'marketing', 'oldSite']);
    expect(sourceOptions[2].label).toBe('Old site (disabled)');
    expect(openAndSave(fields, widget, { title: 'Top pages' })).toMatchObject({
        source: 'oldSite',
        metric: 'pageviews',
        dimension: 'page',
        title: 'Top pages',
    });
});

it('keeps a disabled period and the widget’s own range when saving an unrelated change', () => {
    const widget = saved({ period: LAST_7, periodLabel: 'Last 7 Days', inheritPeriod: false });
    const fields = withSaved(widget);

    expect(optionsFor(fields, 'period').at(-1)).toMatchObject({ label: 'Last 7 Days (disabled)', value: LAST_7 });
    expect(openAndSave(fields, widget, { title: 'Visitors' })).toMatchObject({ period: LAST_7, inheritPeriod: false });
});

it('keeps an inheriting widget following the dashboard range when the default period is disabled', () => {
    const fields = [{ ...schema[2], options: [{ label: 'Today', value: TODAY }] }];
    const widget = saved({ inheritPeriod: true });
    const withOption = withSavedSelectOptions(fields, widget, getSavedSelectOptions(widget, []));

    expect(optionsFor(withOption, 'period').at(-1)).toMatchObject({ label: 'Last 30 Days (disabled)', value: LAST_30 });
    expect(openAndSave(withOption, widget)).toMatchObject({ period: LAST_30, inheritPeriod: true });
});

it('keeps a row limit the list doesn’t offer, shown as its number', () => {
    const widget = saved({ limit: 200 });
    const fields = withSaved(widget);

    expect(optionsFor(fields, 'limit').at(-1)).toEqual({ label: '200', value: '200' });
    expect(openAndSave(fields, widget).limit).toBe(200);
});

it('turns off the inherited range when the user picks another period, and can go back to the saved one', () => {
    const widget = saved({ period: LAST_7, periodLabel: 'Last 7 Days', inheritPeriod: true });
    const fields = withSaved(widget);
    const picked = openAndSave(fields, widget, { period: TODAY });

    expect(picked).toMatchObject({ period: TODAY, inheritPeriod: false });

    // The preset editor keeps the label with the widget, so it mustn't pick up the option's "(disabled)".
    const restored = applyWidgetFieldEffects(picked, { ...picked, period: LAST_7 }, { rawSchema: fields, syncLabels: true }).updated;

    expect(restored).toMatchObject({ period: LAST_7, periodLabel: 'Last 7 Days', inheritPeriod: false });
});

it('doesn’t bring back a chart type the selected source can’t show', () => {
    const typeField = { type: 'select', name: 'type', capabilityFilter: true, options: [{ label: 'Line', value: 'verbb\\metrix\\widgets\\Line' }] };
    const widget = saved({ type: 'verbb\\metrix\\widgets\\Realtime' });

    expect(withSavedSelectOptions([typeField], widget, {})).toEqual([typeField]);
});

it('leaves the lists alone for values they already offer and when there is no widget', () => {
    expect(withSaved(saved({ source: 'marketing' }))).toEqual(schema);
    expect(withSavedSelectOptions(schema, null, {})).toBe(schema);
});

it('falls back to the handle when the saved source is not in the unavailable list', () => {
    const fields = withSaved(saved({ source: 'removedSource' }), []);

    expect(optionsFor(fields, 'source').at(-1)).toEqual({ label: 'removedSource', value: 'removedSource' });
});

it('leaves a hidden single-source field as it is', () => {
    const hidden = [{ type: 'hidden', name: 'source', value: 'umami' }];

    expect(withSavedSelectOptions(hidden, saved({ source: 'oldSite' }), {})).toEqual(hidden);
});
