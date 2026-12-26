import { getErrorMessage } from '@verbb/plugin-kit-core';

/** Server file:line entries from a Craft action failure — never client Axios stacks. */
export function getServerTraceLines(error, maxLines = 5) {
    const data = error?.response?.data;

    if (!data) {
        return [];
    }

    const lines = [];

    if (data.file && data.line) {
        lines.push(`${data.file}:${data.line}`);
    }

    const trace = Array.isArray(data.trace) ? data.trace : [];

    for (let i = 0; i < Math.min(maxLines, trace.length); i++) {
        const item = trace[i];

        if (item?.file && item?.line) {
            lines.push(`${item.file}:${item.line}`);
        }
    }

    return [...new Set(lines)];
}

/**
 * Widget error detail — PK `getErrorMessage` heading/text, but trace is server file:line only.
 * Craft `asFailure(message)` responses have no trace; PK would otherwise fall back to Axios stack.
 */
export function getWidgetErrorDetail(error) {
    const detail = getErrorMessage(error);
    const traceAsArray = getServerTraceLines(error);

    return {
        ...detail,
        traceAsArray,
        trace: traceAsArray.join('\n'),
        traceAsString: traceAsArray.join('\n'),
    };
}

/**
 * Whether a failed widget fetch is likely to succeed if it's made again without anyone changing anything. That covers
 * a request that never got a response (the browser was offline or the connection dropped), a timeout, a rate limit,
 * a server error, and a provider the server says couldn't be reached or was overloaded. Anything else, such as a
 * missing widget, a disabled source or a provider rejecting the request, will fail the same way every time.
 */
export function isRetryableWidgetFetchError(error) {
    const status = error?.response?.status;

    if (!status) {
        return Boolean(error?.request);
    }

    if (error.response.data?.retryable === true) {
        return true;
    }

    return status >= 500 || status === 408 || status === 429;
}

/**
 * Face message for widget fetch failures. Reconnect errors are short enough to show inline;
 * other provider dumps stay behind Details. A widget that will try again by itself says so,
 * instead of asking the user to.
 */
export function getWidgetFetchFaceMessage(error, { retrying = false } = {}) {
    const serverMessage = error?.response?.data?.message
        || getErrorMessage(error)?.text
        || '';

    // The server translates its reconnect message, so it marks the response instead of leaving the text to be matched. A
    // custom source can still send the English message without the mark.
    const reconnect = error?.response?.data?.reconnect === true
        || (typeof serverMessage === 'string' && serverMessage.includes('needs to be reconnected'));

    if (reconnect && serverMessage) {
        return serverMessage;
    }

    if (retrying) {
        return Craft.t('metrix', 'Failed to fetch widget data. Trying again shortly.');
    }

    return Craft.t('metrix', 'Failed to fetch widget data. Please try again.');
}
