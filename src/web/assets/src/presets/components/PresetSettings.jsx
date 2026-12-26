import { useEffect } from 'react';
import { nanoid } from 'nanoid';

import { WidgetSettingsShell } from '@components/WidgetSettingsShell';

import { useWidgetSettingsForm } from '@hooks/useWidgetSettingsForm';
import { preloadWidget } from '@utils/widgets';

export function PresetSettings({
    widget = {},
    onClose,
    onSave,
    isNew = false,
    newWidget,
}) {
    const {
        formRef,
        localData,
        currentSchema,
        handleValuesChange,
        mergeFormData,
        handleSave,
    } = useWidgetSettingsForm({
        widget,
        isNew,
        newWidget,
        syncLabels: true,
    });

    // This form is only mounted while its dialog is open. Craft runs the shortcuts of the top UI layer, so without one for
    // the dialog, the save shortcut would save the preset behind it and lose what's been entered here.
    useEffect(() => {
        const { uiLayerManager } = Garnish;
        // Identifies the layer, so closing the dialog can't remove another one that opened after it.
        const layer = document.createElement('div');

        uiLayerManager.addLayer(layer);
        // Registered with nothing to do, so the browser doesn't offer to save the page instead.
        uiLayerManager.registerShortcut({ keyCode: Garnish.S_KEY, ctrl: true }, () => {});

        return () => uiLayerManager.removeLayer(layer);
    }, []);

    const handleFormSubmit = (data) => {
        const mergedData = mergeFormData(data);

        // Coerce width so the column picker treats newly added rows like saved ones.
        if (mergedData.width != null) {
            mergedData.width = Number(mergedData.width) || 1;
        }

        const preloaded = preloadWidget(mergedData);

        onSave?.({
            ...preloaded,
            __id: widget.__id || nanoid(),
        });
        onClose?.();
    };

    return (
        <WidgetSettingsShell
            formRef={formRef}
            currentSchema={currentSchema}
            localData={localData}
            onSubmit={handleFormSubmit}
            onValuesChange={handleValuesChange}
            onClose={onClose}
            onSave={handleSave}
            isNew={isNew}
        />
    );
}
