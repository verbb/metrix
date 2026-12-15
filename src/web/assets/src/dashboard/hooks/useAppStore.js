import { create } from 'zustand';

import { zustandHmrFix } from '@utils/store';

const useAppStore = create((set) => {
    return {
        currentView: null,
        globalPeriod: null,
        realtimeInterval: null,
        presets: [],
        sources: [],
        unavailableSources: [],
        hiddenWidgetTypes: {},
        viewOptions: [],
        newWidget: {},
        periodOptions: [],
        canManageViewLayouts: false,
        canManageSources: false,
        setup: null,

        setCurrentView: (currentView) => {
            return set({ currentView });
        },

        setGlobalPeriod: (globalPeriod) => {
            return set({ globalPeriod });
        },

        setRealtimeInterval: (realtimeInterval) => {
            return set({ realtimeInterval });
        },

        setPresets: (presets) => {
            return set({ presets });
        },

        setSources: (sources) => {
            return set({ sources });
        },

        setUnavailableSources: (unavailableSources) => {
            return set({ unavailableSources });
        },

        setHiddenWidgetTypes: (hiddenWidgetTypes) => {
            return set({ hiddenWidgetTypes });
        },

        setViewOptions: (viewOptions) => {
            return set({ viewOptions });
        },

        setNewWidget: (newWidget) => {
            return set({ newWidget });
        },

        setPeriodOptions: (periodOptions) => {
            return set({ periodOptions });
        },

        setCanManageViewLayouts: (canManageViewLayouts) => {
            return set({ canManageViewLayouts });
        },

        setCanManageSources: (canManageSources) => {
            return set({ canManageSources });
        },

        setSetup: (setup) => {
            return set({ setup });
        },
    };
});

// Apply HMR fix to maintain state
zustandHmrFix('appStore', useAppStore);

export default useAppStore;
