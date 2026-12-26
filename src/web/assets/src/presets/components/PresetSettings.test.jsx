import React from 'react';
import { beforeEach, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({ cleanup: null }));

vi.mock('react', async(importOriginal) => ({
    ...await importOriginal(),
    useEffect: (effect) => { mocks.cleanup = effect(); },
}));
vi.mock('@components/WidgetSettingsShell', () => ({ WidgetSettingsShell: () => null }));
vi.mock('@hooks/useWidgetSettingsForm', () => ({ useWidgetSettingsForm: () => ({}) }));
vi.mock('@utils/widgets', () => ({ preloadWidget: (data) => data }));

import { PresetSettings } from './PresetSettings.jsx';

const S_KEY = 83;
let layers;
let savePage;

// The parts of Garnish's UI layer manager that decide which shortcut runs. Only the top layer's shortcuts do.
beforeEach(() => {
    mocks.cleanup = null;
    savePage = vi.fn();
    layers = [{ container: null, shortcuts: [{ keyCode: S_KEY, ctrl: true, callback: savePage }] }];
    globalThis.React = React;
    globalThis.document = { createElement: () => ({}) };
    globalThis.Garnish = {
        S_KEY,
        uiLayerManager: {
            addLayer: (container) => layers.push({ container, shortcuts: [] }),
            registerShortcut: (shortcut, callback) => layers.at(-1).shortcuts.push({ ...shortcut, callback }),
            removeLayer: (container) => { layers = layers.filter((layer) => layer.container !== container); },
        },
    };
});

// Garnish stops the browser's own action only when the top layer has the shortcut.
const pressSave = () => {
    const shortcut = layers.at(-1).shortcuts.find(({ keyCode, ctrl }) => keyCode === S_KEY && ctrl);
    shortcut?.callback();

    return { preventsDefault: !!shortcut };
};

it('keeps the save shortcut from saving the preset while a widget dialog is open', () => {
    PresetSettings({});

    expect(pressSave()).toEqual({ preventsDefault: true });
    expect(savePage).not.toHaveBeenCalled();
});

it('gives the save shortcut back to the page when the dialog closes', () => {
    PresetSettings({});
    mocks.cleanup?.();
    pressSave();

    expect(layers).toHaveLength(1);
    expect(savePage).toHaveBeenCalledOnce();
});

it('leaves a layer that opened after the dialog in place', () => {
    PresetSettings({});
    const menu = {};
    Garnish.uiLayerManager.addLayer(menu);
    mocks.cleanup?.();

    expect(layers.at(-1).container).toBe(menu);
});
