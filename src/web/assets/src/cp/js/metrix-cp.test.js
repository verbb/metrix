import { beforeEach, expect, it, vi } from 'vitest';

vi.mock('./cp-field-error.js', () => ({
    clearCpFieldError: vi.fn(),
    getCpFieldErrorLabels: () => ({}),
    mountCpFieldError: vi.fn(),
}));

beforeEach(() => {
    vi.resetModules();
});

it('preserves provider option labels and values as text when refreshing settings', async() => {
    let click;
    const options = [{ label: 'News <Daily> & "Updates"', value: 'site"one' }];
    const select = { val: vi.fn(() => ''), html: vi.fn(), empty: vi.fn(), append: vi.fn() };
    const container = { 0: {}, find: () => select };
    const button = {
        parent: () => ({ parent: () => container }),
        parents: () => ({}),
        data: () => 'test',
        addClass: vi.fn(),
        removeClass: vi.fn(),
    };
    const jquery = (element) => element === document ? { on: (_event, selector, handler) => { if (selector === '[data-refresh-settings]') click = handler; } } : button;
    jquery.each = (values, handler) => values.forEach((value, index) => handler(index, value));
    vi.stubGlobal('document', {});
    vi.stubGlobal('jQuery', jquery);
    vi.stubGlobal('Option', class {
        constructor(text, value) { this.text = text; this.value = value; }
    });
    vi.stubGlobal('Garnish', { getPostData: () => ({}) });
    vi.stubGlobal('Craft', {
        expandPostArray: () => ({ types: { test: {} } }),
        sendActionRequest: vi.fn().mockResolvedValue({ data: options }),
    });

    await import('./metrix-cp.js');
    click.call({}, { preventDefault: vi.fn() });
    await vi.waitFor(() => expect(button.removeClass).toHaveBeenCalled());

    expect(select.html).not.toHaveBeenCalled();
    expect(select.append).toHaveBeenCalledWith(expect.objectContaining({ text: options[0].label, value: options[0].value }));
    vi.unstubAllGlobals();
});

it.each([
    ['keeps the saved choice while the provider still lists it', 'AAAA', ['BBBB', 'AAAA'], ['BBBB', 'AAAA'], 'AAAA'],
    ['asks for a choice when the provider no longer lists the saved one', 'AAAA', ['BBBB'], ['', 'BBBB'], ''],
    ['keeps asking on the next refresh', '', ['BBBB', 'CCCC'], ['', 'BBBB', 'CCCC'], ''],
    ['asks for a choice when the provider lists nothing', 'AAAA', [], [''], ''],
    ['shows the first option when no list was shown before', null, ['BBBB'], ['BBBB'], 'BBBB'],
])('%s when refreshing settings', async(_name, current, listed, expectedValues, expectedValue) => {
    let click;
    // Behaves like jQuery on a real select: a value without an option selects nothing, and an empty select has none.
    const select = {
        options: current === null ? [] : [current],
        selected: current,
        val(value) {
            if (value === undefined) {
                return this.selected;
            }

            this.selected = this.options.includes(value) ? value : null;
        },
        empty() {
            this.options = [];
            this.selected = null;
        },
        append(option) {
            this.options.push(option.value);
            this.selected ??= option.value;
        },
    };
    const container = { 0: {}, find: () => select };
    const button = {
        parent: () => ({ parent: () => container }),
        parents: () => ({}),
        data: () => 'test',
        addClass: vi.fn(),
        removeClass: vi.fn(),
    };
    const jquery = (element) => element === document ? { on: (_event, selector, handler) => { if (selector === '[data-refresh-settings]') click = handler; } } : button;
    jquery.each = (values, handler) => values.forEach((value, index) => handler(index, value));
    vi.stubGlobal('document', {});
    vi.stubGlobal('jQuery', jquery);
    vi.stubGlobal('Option', class {
        constructor(text, value) { this.text = text; this.value = value; }
    });
    vi.stubGlobal('Garnish', { getPostData: () => ({}) });
    vi.stubGlobal('Craft', {
        expandPostArray: () => ({ types: { test: {} } }),
        sendActionRequest: vi.fn().mockResolvedValue({ data: listed.map((value) => ({ label: value, value })) }),
    });

    await import('./metrix-cp.js');
    click.call({}, { preventDefault: vi.fn() });
    await vi.waitFor(() => expect(button.removeClass).toHaveBeenCalled());

    expect(select.options).toEqual(expectedValues);
    expect(select.val()).toBe(expectedValue);
    vi.unstubAllGlobals();
});
