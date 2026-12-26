/**
 * PHP `getGroupedPeriodOptions()` may arrive as a nested array or keyed object.
 */
export function normalizePeriodOptionGroups(periodOptions) {
    if (!periodOptions) {
        return [];
    }

    const groups = Array.isArray(periodOptions)
        ? periodOptions
        : Object.values(periodOptions);

    return groups.filter((group) => Array.isArray(group) && group.length > 0);
}

export function toPeriodOptionValue(value) {
    return value === undefined || value === null ? '' : String(value);
}

export function flattenPeriodOptions(periodOptions) {
    return normalizePeriodOptionGroups(periodOptions).flat();
}

/**
 * Add a widget's saved period to the options when it has been turned off in Enabled Periods. Without it, a picker has no
 * label for its value and shows an empty box. It's disabled, so it can't be picked and saved again. `savedOption` comes
 * from `getSavedSelectOptions()`.
 */
export function withSavedPeriodOption(periodOptions, savedOption) {
    const groups = normalizePeriodOptionGroups(periodOptions);

    if (!savedOption || !groups.length) {
        return periodOptions;
    }

    const isOffered = groups.flat().some((option) => (
        toPeriodOptionValue(option.value) === toPeriodOptionValue(savedOption.value)
    ));

    return isOffered ? periodOptions : [...groups, [{ ...savedOption, disabled: true }]];
}
