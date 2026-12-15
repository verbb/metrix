import { memo, Suspense } from 'react';

import { cn } from '@utils';
import { getWidgetComponent } from '@utils/widgets';

// The widget store keeps unchanged widget objects on each update, so memoising each widget
// re-renders (and redraws the chart of) only the widget whose state changed.
const DashboardWidget = memo(({ widget }) => {
    // Always derive from data.type so chart type changes apply without a grid remount key.
    const Component = getWidgetComponent(widget.data?.type) ?? widget.component;

    if (Component === null) {
        return null;
    }

    const wrapperClassName = cn(
        'col-span-1',
        widget.data.width === '2' ? 'lg:col-span-2' : '',
        widget.data.width === '3' ? 'lg:col-span-3' : '',
    );

    return (
        <Suspense fallback={<div className={wrapperClassName} aria-busy="true" />}>
            <Component
                widget={widget}
                wrapperClassName={wrapperClassName}
            />
        </Suspense>
    );
});

export const DashboardWidgets = ({ widgets, loading }) => {
    return (
        <div
            className={cn(
                'grid auto-rows-widgets gap-4 grid-cols-1 md:grid-cols-2 lg:grid-cols-3',
                loading ? 'opacity-10' : '',
            )}
        >
            {widgets.map((widget) => {
                return <DashboardWidget key={widget.__id} widget={widget} />;
            })}
        </div>
    );
};
