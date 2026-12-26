import { create } from 'zustand';
import { nanoid } from 'nanoid';
import { arrayMove } from '@dnd-kit/sortable';
import { isEqual, omit } from 'lodash-es';

import { api, getWidgetFetchFaceMessage, isRetryableWidgetFetchError } from '@utils';
import { getWidgetDataParams } from '@utils/dashboardPeriod';
import { zustandHmrFix } from '@utils/store';
import { getWidgetComponent, preloadWidget } from '@utils/widgets';
import useAppStore from '@dashboard/hooks/useAppStore';

const REALTIME_TYPE = 'verbb\\metrix\\widgets\\Realtime';

const useWidgetStore = create((set, get) => {
    const reorderQueues = new Map();
    const widgetSaveQueues = new Map();

    return {
        widgets: [],
        collectionGeneration: 0,
        /** Bumped on each dashboard-wide fetch so stale responses cannot overwrite newer period/view state. */
        fetchGeneration: 0,

        loadWidgets: (widgetData) => {
            const widgets = widgetData.map((widget) => {
                return {
                    ...widget,
                    __id: nanoid(),
                    loading: Boolean(widget.data?.id),
                    waitForData: Boolean(widget.data?.id),
                };
            });

            set({ widgets, collectionGeneration: get().collectionGeneration + 1 });

            if (widgets.some((widget) => { return widget.data?.id; })) {
                get().fetchAllWidgetData();
            }
        },

        /**
         * Fetch every widget in parallel so requests overlap and each pane can render
         * as soon as its own response arrives (batch POST was sequential server-side).
         */
        fetchAllWidgetData: async({ refresh = false } = {}) => {
            const widgets = get().widgets.filter((widget) => { return widget.data?.id; });

            if (!widgets.length) {
                return;
            }

            const generation = get().fetchGeneration + 1;
            set({ fetchGeneration: generation });

            await Promise.allSettled(widgets.map((widget) => {
                return get().fetchWidgetData(widget.__id, { refresh });
            }));
        },

        fetchBatchWidgetData: async(refresh = false) => {
            return get().fetchAllWidgetData({ refresh });
        },

        addWidget: (widget) => {
            const newWidget = { ...widget, __id: nanoid() };

            set((state) => {
                return { widgets: [...state.widgets, newWidget] };
            });
        },

        updateWidget: async(widget, updates, fetchData = true) => {
            const current = get().widgets.find((item) => item.__id === widget.__id);

            if (!current) {
                return;
            }

            let queue = widgetSaveQueues.get(current.data.id);

            if (!queue) {
                queue = { promise: Promise.resolve(), requestId: 0, savedData: current.data, fetchData: false };
                widgetSaveQueues.set(current.data.id, queue);
            }

            const requestId = ++queue.requestId;
            // An error hides figures that can be for an earlier date range. Clearing it would show them, so load them again.
            queue.fetchData ||= fetchData || Boolean(current.error);
            const isCurrentSave = () => queue.requestId === requestId
                && get().widgets.some((item) => item.__id === current.__id);

            get().updateWidgetState(current, {
                data: { ...current.data, ...updates },
                // A change that doesn't need new data, such as the width, leaves a load that's already running alone.
                loading: queue.fetchData || Boolean(current.loading),
                waitForData: queue.fetchData || Boolean(current.waitForData),
                error: null,
                ...(queue.fetchData && { requestId: null }),
            });

            const showSavedData = (state) => {
                const shown = get().widgets.find((item) => item.__id === current.__id);
                const typeChanged = shown.data.type !== queue.savedData.type;

                get().updateWidgetState(current, {
                    data: queue.savedData,
                    // Drawing one chart type from another's rows can throw, which replaces the whole dashboard.
                    ...(typeChanged && { component: getWidgetComponent(queue.savedData.type), chartData: null }),
                    ...state,
                });
            };

            // Serialise writes as well as responses so the latest choice survives reload.
            // Keep confirmed data separately from optimistic edits for failure recovery.
            const pending = queue.promise.then(async() => {
                try {
                    const response = await api.post('save-widget', { id: current.data.id, widget: updates });
                    const previousData = queue.savedData;
                    queue.savedData = { ...previousData, ...response.data };

                    // The answer is the whole widget, so it includes anything edited somewhere else since this page got
                    // it. The figures on screen aren't for those settings, so load them again. Only the width is safe.
                    queue.fetchData ||= !isEqual(omit(previousData, 'width'), omit(queue.savedData, 'width'));

                    if (!isCurrentSave()) {
                        return;
                    }

                    showSavedData();

                    if (queue.fetchData) {
                        get().fetchWidgetData(current.__id);
                    }
                } catch (error) {
                    if (!isCurrentSave()) {
                        return;
                    }

                    console.error('Error updating widget:', error);
                    showSavedData({
                        loading: false,
                        waitForData: false,
                        error: {
                            message: Craft.t('metrix', 'Failed to update widget. Please try again.'),
                            error,
                        },
                    });
                }
            });
            queue.promise = pending;
            await pending;

            if (queue.promise === pending) {
                widgetSaveQueues.delete(current.data.id);
            }
        },

        removeWidget: async(widget) => {
            // Update client-side state
            get().updateWidgetState(widget, { loading: true, error: null });

            try {
                // Remove server-side widget
                await api.post('delete-widget', { id: widget.data.id });

                // Remove from client-side store
                set((state) => {
                    return {
                        widgets: state.widgets.filter((w) => { return w.__id !== widget.__id; }),
                    };
                });
            } catch (error) {
                console.error('Error deleting widget:', error);

                get().updateWidgetState(widget, {
                    loading: false,
                    error: {
                        message: Craft.t('metrix', 'Failed to delete widget. Please try again.'),
                        error,
                    },
                });
            }
        },

        duplicateWidget: async(originalWidget) => {
            const newWidgetId = nanoid();

            // Add placeholder duplicate widget client-side
            const newWidget = {
                ...originalWidget,
                __id: newWidgetId,
                data: { ...originalWidget.data, id: null }, // Reset server ID
                loading: true,
                waitForData: true, // Prevent fetching until saved
                chartData: null, // The saved widget can have another chart type, if it was changed somewhere else
            };

            set((state) => { return { widgets: [...state.widgets, newWidget] }; });

            try {
                // Duplicate on server
                const response = await api.post('duplicate-widget', { id: originalWidget.data.id });

                // Update client-side widget
                get().updateWidgetState(newWidget, {
                    data: { ...newWidget.data, ...response.data },
                    waitForData: false,
                });

                // The duplication endpoint returns widget settings, not chart rows.
                // Resolve the placeholder through the same data lifecycle as every
                // other widget so it cannot remain behind its loading overlay.
                await get().fetchWidgetData(newWidgetId);
            } catch (error) {
                console.error('Error duplicating widget:', error);

                if (!get().widgets.some((widget) => widget.__id === newWidgetId)) {
                    return;
                }

                // No saved identity exists to retry or delete this placeholder.
                set((state) => ({ widgets: state.widgets.filter((widget) => widget.__id !== newWidgetId) }));
                Craft.cp.displayError(Craft.t('metrix', 'Failed to duplicate widget. Please try again.'));
            }
        },

        fetchWidgetData: async(id, { refresh = false, retry = false } = {}) => {
            const widget = get().widgets.find((w) => { return w.__id === id; });

            if (!widget) {
                console.error(`Widget with id ${id} not found.`);
                return;
            }

            const generation = get().fetchGeneration;
            const requestId = nanoid();
            const isCurrentRequest = () => {
                return get().fetchGeneration === generation
                    && get().widgets.find((current) => current.__id === id)?.requestId === requestId;
            };

            const isRepeat = Boolean((refresh || widget.data?.type === REALTIME_TYPE) && widget.chartData && !widget.loading && !widget.error);

            // A Realtime widget trying again after a failure keeps its error on screen until it gets an answer, so the
            // message doesn't flash away behind a spinner on every attempt.
            get().updateWidgetState(widget, retry
                ? { requestId, waitForData: true }
                : { requestId, loading: true, waitForData: true, error: null });

            try {
                const payload = getWidgetDataParams(widget, { refresh });

                const response = refresh
                    ? await api.post('widget-data', payload)
                    : await api.get('widget-data', payload);

                if (!isCurrentRequest()) {
                    return;
                }

                // The server adds the widget's settings when they were edited somewhere else since this page got them.
                // Take them with the figures, which are for the new settings. The width doesn't affect the figures, so
                // keep the one on screen.
                const settings = response.data?._widget;

                // A new chart type would close the settings dialog and lose what's typed in it, so leave the widget alone
                // until the dialog closes. A poll or a refresh can go back to the figures it was replacing. After any other
                // request they're for other settings, so the widget keeps loading.
                if (settings && get().widgets.find((current) => current.__id === id).settingsOpen) {
                    get().updateWidgetState(widget, {
                        heldSettingsKey: widget.data.settingsKey,
                        ...(isRepeat && { loading: false, waitForData: false, failedPolls: 0 }),
                    });

                    return;
                }

                const width = get().widgets.find((current) => current.__id === id).data.width;
                const editedWidget = settings ? preloadWidget({ ...settings, width }) : null;

                // The request left out the dashboard's date range if the old settings didn't follow it. Ask again when
                // the new ones do. That request sends the range, so this can't repeat.
                if (editedWidget && !payload.globalPeriod && getWidgetDataParams(editedWidget).globalPeriod) {
                    get().updateWidgetState(widget, { ...editedWidget, chartData: null });
                    await get().fetchWidgetData(id);

                    return;
                }

                // Update with fetched data
                get().updateWidgetState(widget, {
                    ...editedWidget,
                    chartData: response.data, // Store fetched chart data
                    loading: false,
                    waitForData: false,
                    error: null,
                    failedPolls: 0,
                });
            } catch (error) {
                if (!isCurrentRequest()) {
                    return;
                }

                // The server throttles manual refreshes with a short per-widget cooldown (429).
                // The data on screen is still valid, so restore the pre-refresh state and say why.
                if (refresh && error?.response?.status === 429) {
                    get().updateWidgetState(widget, {
                        loading: false,
                        waitForData: false,
                        error: widget.error ?? null,
                    });

                    Craft.cp?.displayNotice?.(
                        error.response.data?.message
                            || Craft.t('metrix', 'This widget was refreshed recently. Please wait before refreshing it again.'),
                    );

                    return;
                }

                // Realtime widgets try again by themselves after a failure that could clear up without anyone changing
                // anything, such as a dropped connection or a provider outage. The count sets how long they wait.
                const retryable = widget.data?.type === REALTIME_TYPE && isRetryableWidgetFetchError(error);

                get().updateWidgetState(widget, {
                    loading: false,
                    waitForData: false,
                    failedPolls: retryable ? (widget.failedPolls ?? 0) + 1 : 0,
                    error: {
                        message: getWidgetFetchFaceMessage(error, { retrying: retryable }),
                        error,
                        retryable,
                    },
                });
            }
        },

        /** Tells the store when a widget's settings dialog opens and closes, and catches up on an edit held back meanwhile. */
        setSettingsOpen: (id, settingsOpen) => {
            const widget = get().widgets.find((current) => current.__id === id);

            if (!widget) {
                return;
            }

            get().updateWidgetState(widget, { settingsOpen, heldSettingsKey: null });

            // Saving the dialog gives the widget a new key, and it then loads its figures itself.
            if (!settingsOpen && widget.heldSettingsKey && widget.heldSettingsKey === widget.data.settingsKey) {
                get().fetchWidgetData(id);
            }
        },

        reorderWidgets: async(sourceWidget, targetWidget) => {
            const { widgets, collectionGeneration } = get();
            const view = useAppStore.getState().currentView;
            const currentIndex = widgets.findIndex((widget) => { return widget.__id === sourceWidget.__id; });
            const newIndex = widgets.findIndex((widget) => { return widget.__id === targetWidget.__id; });

            if (currentIndex === -1 || newIndex === -1) {
                console.error('Widget not found in the current list.');
                return;
            }

            // Create a reordered list
            const reorderedWidgets = arrayMove(widgets, currentIndex, newIndex);

            // Update the local state
            set({ widgets: reorderedWidgets });

            // Persist each view's orders in submission order. A failed later save
            // returns to the last confirmed order, not an earlier optimistic snapshot.
            let queue = reorderQueues.get(view);

            if (!queue) {
                queue = { promise: Promise.resolve(), requestId: 0, savedIds: widgets.map((widget) => widget.data.id) };
                reorderQueues.set(view, queue);
            }

            const requestId = ++queue.requestId;
            const ids = reorderedWidgets.map((widget) => widget.data.id).filter(Boolean);
            const pending = queue.promise.then(async() => {
                try {
                    await api.post('save-widget-order', { ids });
                    queue.savedIds = ids;
                } catch (error) {
                    if (requestId !== queue.requestId || collectionGeneration !== get().collectionGeneration) {
                        return;
                    }

                    console.error('Error saving widget order:', error);
                    const positions = new Map(queue.savedIds.map((id, index) => [id, index]));

                    // Retain refreshed data and newly added/deleted widgets while rolling back order.
                    set((state) => ({ widgets: [...state.widgets].sort((a, b) => {
                        return (positions.get(a.data.id) ?? Infinity) - (positions.get(b.data.id) ?? Infinity);
                    }) }));

                    Craft.cp?.displayError?.(
                        Craft.t('metrix', 'Failed to save widget order. Please try again.'),
                    );
                }
            });
            queue.promise = pending;
            await pending;

            if (queue.promise === pending) {
                reorderQueues.delete(view);
            }
        },

        refreshWidgetData: async(id) => {
            return get().fetchWidgetData(id, { refresh: true });
        },

        updateWidgetState: (widget, updates) => {
            set((state) => {
                const widgets = state.widgets.map((w) => {
                    if (w.__id === widget.__id) {
                        return { ...w, ...updates };
                    }

                    return w;
                });

                return { widgets };
            });
        },

        clearWidgets: () => {
            set({ widgets: [], collectionGeneration: get().collectionGeneration + 1 });
        },
    };
});

// Apply HMR fix to maintain state
zustandHmrFix('widgetStore', useWidgetStore);

export default useWidgetStore;
