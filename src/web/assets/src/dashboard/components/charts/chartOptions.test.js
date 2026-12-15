import { describe, expect, it, vi } from 'vitest';

// The real '@utils' barrel loads Plugin Kit web components, which need a DOM.
vi.mock('@utils', async () => ({
    ...(await import('@utils/constants')),
    ...(await import('@utils/format')),
    ...(await import('@utils/theme')),
}));

import {
    ISOLATED_POINT_RADIUS,
    buildCartesianScales,
    isIsolatedValue,
    isolatedPointRadius,
} from './chartOptions.js';

function xTickLabels(scales, labels) {
    const ticks = labels.map((_label, value) => ({ value }));
    const scale = { getLabelForValue: (value) => labels[value] };

    return ticks.map((tick, index) => scales.x.ticks.callback.call(scale, tick.value, index, ticks));
}

describe('isolated line values', () => {
    it('treats a value with no value on either side as isolated', () => {
        expect(isIsolatedValue([431], 0)).toBe(true);
        expect(isIsolatedValue([431, null, null], 0)).toBe(true);
        expect(isIsolatedValue([null, null, 431], 2)).toBe(true);
        expect(isIsolatedValue([12, null, 431, undefined, 8], 2)).toBe(true);
        expect(isIsolatedValue([Number.NaN, 431, null], 1)).toBe(true);
    });

    it('treats a value with a neighbour, including zero, as part of the line', () => {
        expect(isIsolatedValue([961, 431], 0)).toBe(false);
        expect(isIsolatedValue([961, 431], 1)).toBe(false);
        expect(isIsolatedValue([null, 431, 0], 1)).toBe(false);
        expect(isIsolatedValue([0, null], 0)).toBe(true);
    });

    it('ignores missing values and indexes', () => {
        expect(isIsolatedValue([null], 0)).toBe(false);
        expect(isIsolatedValue([431], 3)).toBe(false);
        expect(isIsolatedValue([431], undefined)).toBe(false);
        expect(isIsolatedValue(undefined, 0)).toBe(false);
    });

    it('only gives isolated values a marker', () => {
        const pointRadius = isolatedPointRadius();
        const data = [431, null, 300, 310, null];

        expect(data.map((_value, dataIndex) => pointRadius({ dataset: { data }, dataIndex }))).toEqual([ISOLATED_POINT_RADIUS, 0, 0, 0, 0]);
        expect(isolatedPointRadius(6)({ dataset: { data: [5] }, dataIndex: 0 })).toBe(6);
        expect(pointRadius({ dataIndex: 0 })).toBe(0);
    });
});

describe('line x-axis', () => {
    const formats = { xAxisFormat: 'string', yAxisFormat: 'string', style: 'line' };

    it('centres a single bucket and keeps its label', () => {
        const scales = buildCartesianScales({ ...formats, labelCount: 1 });

        expect(scales.x.offset).toBe(true);
        expect(xTickLabels(scales, ['2026-12-01'])).toEqual(['2026-12-01']);
    });

    it('keeps both labels inside the plot for two buckets', () => {
        const scales = buildCartesianScales({ ...formats, labelCount: 2 });

        expect(scales.x.offset).toBeUndefined();
        expect(scales.x.ticks.align).toBe('inner');
        expect(xTickLabels(scales, ['2026-11-01', '2026-12-01'])).toEqual(['2026-11-01', '2026-12-01']);
    });

    it('keeps the edge-to-edge axis and hides the edge labels from three buckets', () => {
        const scales = buildCartesianScales({ ...formats, labelCount: 3 });

        expect(scales.x.offset).toBeUndefined();
        expect(scales.x.ticks.align).toBeUndefined();
        expect(xTickLabels(scales, ['Jan', 'Feb', 'Mar'])).toEqual(['', 'Feb', '']);
    });

    it('leaves bar charts unchanged', () => {
        const scales = buildCartesianScales({ xAxisFormat: 'string', yAxisFormat: 'string', labelCount: 1 });

        expect(scales.x.offset).toBeUndefined();
        expect(scales.x.ticks.align).toBeUndefined();
        expect(xTickLabels(scales, ['Dec'])).toEqual(['Dec']);
    });
});
