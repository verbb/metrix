import { beforeEach, describe, expect, it } from 'vitest';

import { getWidgetFetchFaceMessage, isRetryableWidgetFetchError } from './widgetError.js';

describe('widget fetch errors', () => {
    beforeEach(() => {
        globalThis.Craft = { t: (_category, message) => message };
    });

    it.each([
        ['no response, such as the browser being offline', { request: {} }],
        ['a request timeout', { response: { status: 408 } }],
        ['a rate limit', { response: { status: 429 } }],
        ['a server error', { response: { status: 500 } }],
        ['a provider that can’t be reached', { response: { status: 502 } }],
        ['an unavailable server', { response: { status: 503 } }],
        ['a provider the server says is down or overloaded', { response: { status: 400, data: { retryable: true, message: 'Bad gateway' } } }],
    ])('can try again after %s', (_label, error) => {
        expect(isRetryableWidgetFetchError(error)).toBe(true);
    });

    it.each([
        ['a bad request', { response: { status: 400, data: { message: 'This source does not support realtime data.' } } }],
        ['a permission error', { response: { status: 403 } }],
        ['a missing action', { response: { status: 404 } }],
        ['an error thrown before any request was made', new Error('Broken')],
        ['nothing at all', undefined],
    ])('stops after %s', (_label, error) => {
        expect(isRetryableWidgetFetchError(error)).toBe(false);
    });

    it('says when the widget will try again by itself', () => {
        const error = { response: { status: 502, data: { message: 'Provider down' } } };

        expect(getWidgetFetchFaceMessage(error, { retrying: true })).toBe('Failed to fetch widget data. Trying again shortly.');
        expect(getWidgetFetchFaceMessage(error)).toBe('Failed to fetch widget data. Please try again.');
    });

    it('keeps the reconnect message when the source needs reconnecting', () => {
        const message = 'This source needs to be reconnected. Open Sources, edit the source, and connect again.';

        expect(getWidgetFetchFaceMessage({ response: { status: 400, data: { message } } }, { retrying: true })).toBe(message);
    });

    it.each([
        ['translated', 'Diese Quelle muss neu verbunden werden.'],
        ['reworded', 'The connection to Google has expired. Ask the web team to connect it again.'],
    ])('keeps a %s reconnect message the server has marked', (_label, message) => {
        const error = { response: { status: 400, data: { message, reconnect: true } } };

        expect(getWidgetFetchFaceMessage(error)).toBe(message);
        expect(getWidgetFetchFaceMessage(error, { retrying: true })).toBe(message);
    });

    it('keeps other provider errors behind Details', () => {
        expect(getWidgetFetchFaceMessage({ response: { status: 400, data: { message: 'Zugriff verweigert' } } })).toBe('Failed to fetch widget data. Please try again.');
    });
});
