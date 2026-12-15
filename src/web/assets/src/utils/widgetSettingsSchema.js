/**
 * Adapt Metrix PHP widget settings (`type`, `validation`) to Plugin Kit SchemaForm (`$field`, `required`).
 */

const METRIX_FIELD_TYPES = new Set([
    'text',
    'select',
    'combobox',
    'checkbox',
    'hidden',
]);

const normalizeMetrixField = (field) => {
    if (!field?.name || !METRIX_FIELD_TYPES.has(field.type)) {
        return null;
    }

    // Hidden values stay in form state but are not rendered by SchemaFormEngine.
    if (field.type === 'hidden') {
        return null;
    }

    // Eager-load lists (metrics/dimensions): Metrix `$field: eagerCombobox`, not kit typeahead async.
    if (typeof field.fetchOptions === 'function' || typeof field.loadOptions === 'function') {
        return {
            $field: 'eagerCombobox',
            name: field.name,
            label: field.label,
            instructions: field.instructions,
            placeholder: field.placeholder,
            required: Boolean(field.validation?.required),
            emptyMessage: Craft.t('metrix', 'No options found.'),
            loadOptions: field.loadOptions || field.fetchOptions,
            loadKey: field.loadKey ?? '',
            options: Array.isArray(field.options) ? field.options : [],
        };
    }

    const normalized = {
        $field: field.type,
        name: field.name,
        label: field.label,
        instructions: field.instructions,
        placeholder: field.placeholder,
    };

    if (Array.isArray(field.options) && field.options.length) {
        normalized.options = field.options;
    }

    if (field.validation?.required) {
        normalized.required = true;
    }

    return normalized;
};

export const buildWidgetSettingsSchemaIndex = (rawFields = []) => {
    const schema = rawFields
        .map(normalizeMetrixField)
        .filter(Boolean);

    return {
        schema,
        fieldEntries: schema.map((field) => ({
            path: field.name,
            field,
        })),
    };
};

export const buildWidgetSettingsDefaultValues = (rawFields = [], data = {}) => {
    return rawFields.reduce((values, field) => {
        if (!field?.name) {
            return values;
        }

        if (field.type === 'hidden') {
            values[field.name] = data[field.name] ?? field.value ?? '';
            return values;
        }

        values[field.name] = data[field.name] ?? '';
        return values;
    }, {});
};

/**
 * Keep a widget's saved values selectable when a select no longer offers them, such as a disabled source or
 * period, or a row limit set through the API or a preset. Plugin Kit's select would otherwise swap in its first
 * option, so saving an unrelated change would also change the value (and a source swap clears metric and dimension).
 * `savedOptions` supplies a labelled option per field name, otherwise the value is shown as it is. `configuredSources`
 * labels the configured source when a hidden single-source field has to become a select.
 */
export const withSavedSelectOptions = (rawFields = [], savedValues = null, savedOptions = {}, configuredSources = []) => {
    if (!savedValues) {
        return rawFields;
    }

    return rawFields.map((field) => {
        // With one configured source, the Source field is hidden and holds that source. A widget saved on a source that
        // isn't available here would then show nothing about it and have no way to move to the configured one, so
        // offer both in a select. Only widgets saved on an unavailable source get this, so the usual layout is unchanged.
        if (field?.type === 'hidden' && field.name === 'source') {
            const savedSource = savedValues.source;

            if (!savedSource || savedSource === field.value || !savedOptions.source) {
                return field;
            }

            const configuredSource = configuredSources.find((option) => option.value === field.value)
                ?? { label: String(field.value), value: field.value };

            return {
                type: 'select',
                name: 'source',
                label: Craft.t('metrix', 'Source'),
                instructions: Craft.t('metrix', 'Select the data source for the widget.'),
                validation: { required: true },
                options: [configuredSource, savedOptions.source],
            };
        }

        if (field?.type !== 'select' || !field.name || !Array.isArray(field.options)) {
            return field;
        }

        // Chart types are filtered by what the selected source supports, so a type it can't show has to stay out.
        if (field.capabilityFilter) {
            return field;
        }

        const savedValue = savedValues[field.name];

        if (savedValue === undefined || savedValue === null || savedValue === '') {
            return field;
        }

        if (field.options.some((option) => String(option.value) === String(savedValue))) {
            return field;
        }

        const option = savedOptions[field.name] ?? { label: String(savedValue), value: String(savedValue) };

        return { ...field, options: [...field.options, option] };
    });
};

/**
 * Labels for saved values a select no longer offers. Sources come labelled from the server. A saved period
 * that's missing from the list has been disabled under Settings → Widgets.
 */
export const getSavedSelectOptions = (savedValues, unavailableSources) => {
    const options = {};

    const source = (unavailableSources || []).find((entry) => entry.value === savedValues?.source);

    if (source) {
        options.source = source;
    }

    if (savedValues?.period && savedValues.periodLabel) {
        options.period = {
            label: Craft.t('metrix', '{name} (disabled)', { name: savedValues.periodLabel }),
            value: savedValues.period,
            periodLabel: savedValues.periodLabel,
        };
    }

    return options;
};

export const getWidgetSettingsSchemaKey = (rawFields = []) => {
    return rawFields.map((field) => field.name).join('|');
};
