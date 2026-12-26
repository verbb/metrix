import { useState, useSyncExternalStore } from 'react';

import {
    DndContext,
    closestCenter,
    useSensor,
    useSensors,
    PointerSensor,
    KeyboardSensor,
} from '@dnd-kit/core';

import {
    restrictToVerticalAxis,
    restrictToParentElement,
} from '@dnd-kit/modifiers';

import {
    SortableContext,
    verticalListSortingStrategy,
    useSortable,
} from '@dnd-kit/sortable';

import { CSS } from '@dnd-kit/utilities';

import { Button } from '@verbb/plugin-kit-react/components/Button';
import { Icon } from '@verbb/plugin-kit-react/components/Icon';
import { Popover } from '@verbb/plugin-kit-react/components/Popover';

import { WidthPicker } from '@components/WidthPicker';

import useAppStore from '@dashboard/hooks/useAppStore';
import useWidgetStore from '@dashboard/hooks/useWidgetStore';

import { cn } from '@utils';

/** Legacy Lucide X — stroke icon used in presets + layout settings (not filled xmark). */
const RemoveIcon = () => (
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" className="size-4" aria-hidden="true">
        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
    </svg>
);

const WidgetLayoutRow = ({
    widget,
    handleWidthChange,
    handleRemove,
    dragHandleProps = null,
    className,
}) => (
    <div className={cn('metrix-layout-settings-row flex items-start gap-2', className)}>
        <div className="shrink-0 text-gray-400">
            {widget.component?.meta?.icon && <Icon icon={widget.component.meta.icon} className="size-5" />}
        </div>

        <div className="min-w-0 flex-1">
            <div className="text-sm font-medium leading-tight">
                {widget.data.dimensionLabel && `${widget.data.dimensionLabel} - `}
                {widget.data.metricLabel}
            </div>

            <div className="text-xs font-medium text-gray-400">
                {widget.component?.meta?.name || Craft.t('metrix', 'Widget type unavailable')} - {widget.data.periodLabel}
            </div>
        </div>

        <div className="metrix-layout-settings-row__actions">
            <WidthPicker
                value={widget.data.width}
                onChange={handleWidthChange}
            />

            <button
                type="button"
                className="metrix-layout-settings-row__btn metrix-layout-settings-row__btn--drag"
                title={Craft.t('metrix', 'Drag to reorder')}
                aria-label={Craft.t('metrix', 'Drag to reorder')}
                {...dragHandleProps}
            >
                <Icon icon="grip-move" className="size-4" />
            </button>

            <button
                type="button"
                className="metrix-layout-settings-row__btn metrix-layout-settings-row__btn--danger"
                title={Craft.t('metrix', 'Remove Widget')}
                aria-label={Craft.t('metrix', 'Remove Widget')}
                onClick={handleRemove}
            >
                <RemoveIcon />
            </button>
        </div>
    </div>
);

const DraggableWidgetRow = ({
    widget,
    handleWidthChange,
    handleRemove,
}) => {
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: widget.__id });

    const style = {
        // Translate only — Transform includes scaleY during sort, which squashes taller rows.
        transform: CSS.Translate.toString(transform),
        transition,
    };

    return (
        <div
            ref={setNodeRef}
            style={style}
            className={cn(
                'metrix-layout-settings-sortable',
                isDragging && 'metrix-layout-settings-sortable--dragging',
            )}
        >
            <WidgetLayoutRow
                widget={widget}
                handleWidthChange={handleWidthChange}
                handleRemove={handleRemove}
                // Without a registered handle, dnd-kit focuses the row's first button after a keyboard move.
                dragHandleProps={{ ref: setActivatorNodeRef, ...attributes, ...listeners }}
            />
        </div>
    );
};

// The 400px panel only fits beside the gear on wider screens. On narrow ones it opens below the gear instead, where
// it can use the width of the screen. Rendering without a browser (tests, server markup) keeps the wide placement.
const WIDE_LAYOUT_QUERY = '(min-width: 768px)';

const subscribeToWideLayout = (onChange) => {
    const query = window.matchMedia?.(WIDE_LAYOUT_QUERY);

    query?.addEventListener('change', onChange);

    return () => query?.removeEventListener('change', onChange);
};

const getIsWideLayout = () => window.matchMedia?.(WIDE_LAYOUT_QUERY).matches ?? true;

const getIsWideLayoutWithoutBrowser = () => true;

export const WidgetLayoutSettings = () => {
    const canManageViewLayouts = useAppStore((state) => state.canManageViewLayouts);
    const widgets = useWidgetStore((state) => state.widgets);
    const reorderWidgets = useWidgetStore((state) => state.reorderWidgets);
    const updateWidget = useWidgetStore((state) => state.updateWidget);
    const removeWidget = useWidgetStore((state) => state.removeWidget);

    const [isOpen, setIsOpen] = useState(false);
    const isWideLayout = useSyncExternalStore(subscribeToWideLayout, getIsWideLayout, getIsWideLayoutWithoutBrowser);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { delay: 0, tolerance: 5 } }),
        useSensor(KeyboardSensor),
    );

    if (!canManageViewLayouts) {
        return null;
    }

    const handleDragEnd = async({ active, over }) => {
        if (active.id !== over?.id) {
            const sourceWidget = widgets.find((widget) => widget.__id === active.id);
            const targetWidget = widgets.find((widget) => widget.__id === over?.id);

            if (sourceWidget && targetWidget) {
                await reorderWidgets(sourceWidget, targetWidget);
            }
        }
    };

    const handleWidthChange = (widget, newWidth) => {
        updateWidget(widget, { width: newWidth }, false);
    };

    const handleRemove = (widget) => {
        const confirmation = window.confirm(
            Craft.t('metrix', 'Are you sure you want to delete this widget? This action cannot be undone.'),
        );

        if (confirmation) {
            removeWidget(widget);
        }
    };

    return (
        <Popover
            open={isOpen}
            placement={isWideLayout ? 'left-start' : 'bottom-end'}
            sideOffset={3}
            flush
            withArrow
            className="metrix-layout-settings-popover"
            onPkOpenChange={(event) => {
                const nextOpen = Boolean(event.detail?.open ?? event.target?.open);

                setIsOpen(nextOpen);
            }}
        >
            <Button
                slot="trigger"
                type="button"
                variant="default"
                className="metrix-layout-settings-trigger"
                title={Craft.t('metrix', 'Layout settings')}
                aria-label={Craft.t('metrix', 'Layout settings')}
            >
                <Icon icon="gear" />
            </Button>

            <div className="metrix-layout-settings-panel">
                {isOpen ? (
                    <DndContext
                        sensors={sensors}
                        collisionDetection={closestCenter}
                        modifiers={[restrictToVerticalAxis, restrictToParentElement]}
                        onDragEnd={handleDragEnd}
                    >
                        <SortableContext
                            strategy={verticalListSortingStrategy}
                            items={widgets.map((widget) => widget.__id)}
                        >
                            <div className="flex flex-col gap-4">
                                {widgets.map((widget) => (
                                    <DraggableWidgetRow
                                        key={widget.__id}
                                        widget={widget}
                                        handleWidthChange={(newWidth) => handleWidthChange(widget, newWidth)}
                                        handleRemove={() => handleRemove(widget)}
                                    />
                                ))}
                            </div>
                        </SortableContext>
                    </DndContext>
                ) : null}
            </div>
        </Popover>
    );
};
