import { describe, expect, it } from 'vitest';

import { getValueDirection } from './direction.js';

describe('getValueDirection', () => {
    it('keeps paths, URLs and host names left to right', () => {
        ['/', '/about', '/blog/ünïcode/', '/مدونة/', 'https://example.com/a', 'android-app://com.example', 'example.com', 'www.example.com/blog/', 'localhost.test:8080'].forEach((value) => {
            expect(getValueDirection(value)).toBe('ltr');
        });
    });

    it('lets other text take its own direction', () => {
        ['United States', 'Chrome', 'Mac OS X', '404 Page not found', 'What is new?', 'مرحبا بالعالم!', 'Other', 'e.g. home'].forEach((value) => {
            expect(getValueDirection(value)).toBe('auto');
        });
    });

    it('leaves empty and non-string values alone', () => {
        ['', null, undefined, 42].forEach((value) => {
            expect(getValueDirection(value)).toBeUndefined();
        });
    });
});
