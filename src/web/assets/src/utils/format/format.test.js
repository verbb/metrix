import { describe, expect, it } from 'vitest';

import { durationFormat } from './duration.js';
import { moneyLongFormat, moneyShortFormat } from './money.js';
import { numberLongFormat, numberShortFormat } from './number.js';

describe('dashboard value formatting', () => {
    it('formats duration boundaries without dropping hours or zero-padding seconds', () => {
        expect(durationFormat(59)).toBe('59s');
        expect(durationFormat(61)).toBe('1m 01s');
        expect(durationFormat(3661)).toBe('1h 1m 1s');
    });

    it('uses stable abbreviated and long number formats', () => {
        expect(numberShortFormat(1_250)).toBe('1.2k');
        expect(numberShortFormat(125_000_000)).toBe('125M');
        expect(numberLongFormat(1_234_567)).toBe('1,234,567');
    });

    it('abbreviates trillions like the steps below them', () => {
        expect(numberShortFormat(999_000_000_000)).toBe('999B');
        expect(numberShortFormat(1_000_000_000_000)).toBe('1T');
        expect(numberShortFormat(1_234_567_890_123)).toBe('1.2T');
        expect(numberShortFormat(123_456_789_012_345)).toBe('123T');
        expect(numberShortFormat(1_234_000_000_000_000)).toBe('1234T');
        expect(moneyShortFormat(1_234_567_890_123)).toBe('1.2T');
    });

    it('formats numeric money values in abbreviated form, including zero', () => {
        expect(moneyShortFormat(1_250)).toBe('1.2k');
        expect(moneyShortFormat(0)).toBe('0');
    });

    it('formats numeric money values in long form, including zero', () => {
        expect(moneyLongFormat(1_234_567)).toBe('1,234,567');
        expect(moneyLongFormat(0)).toBe('0');
    });

    it('preserves preformatted money values from providers', () => {
        const value = { short: '$1.2k', long: '$1,250.00' };

        expect(moneyShortFormat(value)).toBe('$1.2k');
        expect(moneyLongFormat(value)).toBe('$1,250.00');
    });

    it('uses a placeholder for missing money values', () => {
        expect(moneyShortFormat(null)).toBe('-');
        expect(moneyLongFormat(undefined)).toBe('-');
    });

    it.each([
        [5.333333333333333, '5.333'],
        [1.0869565217391304, '1.087'],
        [24.99 + 6.2 + 5.55, '36.74'],
        [-5.333333333333333, '-5.333'],
        [0.0123456789, '0.0123'],
        [0.0004, '0.0004'],
        [999.9999, '1k'],
    ])('shortens the long decimals of %s', (value, expected) => {
        expect(numberShortFormat(value)).toBe(expected);
    });

    it.each([
        [0, '0'], [7, '7'], [999, '999'], [4.5, '4.5'], [19.99, '19.99'], [-12, '-12'],
        [1_000, '1k'], [1_999.999, '1.9k'], [99_999.5, '99.9k'], [100_500.7, '100k'], [2_500_000.25, '2.5M'],
    ])('leaves whole numbers, short decimals and values from 1,000 up as they were (%s)', (value, expected) => {
        expect(numberShortFormat(value)).toBe(expected);
    });
});
