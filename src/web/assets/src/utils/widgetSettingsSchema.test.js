import { expect, it } from 'vitest';
import { buildWidgetSettingsDefaultValues, withSavedSourceOption } from './widgetSettingsSchema';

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
    { type: 'combobox', name: 'metric' },
    { type: 'combobox', name: 'dimension' },
];

const unavailableSources = [
    { label: 'Old site (disabled)', value: 'oldSite', capabilities: { realtime: false, dimensions: true } },
];

it('keeps a widget on a disabled source with its metric and dimension when editing its settings', () => {
    const widget = { source: 'oldSite', title: 'Pages', metric: 'pageviews', dimension: 'page' };
    const fields = withSavedSourceOption(schema, widget.source, unavailableSources);
    const sourceField = fields.find((field) => field.name === 'source');

    expect(sourceField.options.map((option) => option.value)).toEqual(['umami', 'marketing', 'oldSite']);
    expect(sourceField.options[2].label).toBe('Old site (disabled)');
    expect(buildWidgetSettingsDefaultValues(fields, widget)).toMatchObject({
        source: 'oldSite',
        metric: 'pageviews',
        dimension: 'page',
    });
});

it('leaves the source list alone for widgets on a configured source and for new widgets', () => {
    expect(withSavedSourceOption(schema, 'marketing', unavailableSources)).toEqual(schema);
    expect(withSavedSourceOption(schema, null, unavailableSources)).toBe(schema);
});

it('falls back to the handle when the saved source is not in the unavailable list', () => {
    const fields = withSavedSourceOption(schema, 'removedSource', []);

    expect(fields[0].options.at(-1)).toEqual({ label: 'removedSource', value: 'removedSource' });
});

it('leaves a hidden single-source field as it is', () => {
    const hidden = [{ type: 'hidden', name: 'source', value: 'umami' }];

    expect(withSavedSourceOption(hidden, 'oldSite', unavailableSources)).toEqual(hidden);
});
