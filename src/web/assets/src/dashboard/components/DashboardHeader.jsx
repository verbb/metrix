import { SelectInput } from '@verbb/plugin-kit-react/components/SelectInput';

import { GroupedPeriodSelect } from '@components/GroupedPeriodSelect';
import { WidgetNew } from '@dashboard/components/widgets/WidgetNew';
import { WidgetLayoutSettings } from '@dashboard/components/widgets/WidgetLayoutSettings';
import useAppStore from '@dashboard/hooks/useAppStore';
import { normalizePeriodOptionGroups } from '@utils/periodOptions';

export const DashboardHeader = ({
    viewOptions,
    currentView,
    onChangeView,
    periodOptions,
    globalPeriod,
    onGlobalPeriodChange,
    showViewSelect,
    showHeaderActions,
    showGlobalPeriod,
}) => {
    const canManageViewLayouts = useAppStore((state) => state.canManageViewLayouts);
    const periodGroups = normalizePeriodOptionGroups(periodOptions);

    // Both rows wrap so that, on a narrow screen, the selects and actions move onto new lines instead of overlapping
    // each other. `ms-auto` keeps the actions at the end of the row when they wrap. Wide screens still get a single row.
    return (
        <header className="flex flex-wrap items-center justify-between mb-4 gap-x-4 gap-y-2">
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2 min-w-0">
                <h1 className="font-bold text-lg shrink-0" title={Craft.t('metrix', 'Dashboard')}>
                    {Craft.t('metrix', 'Dashboard')}
                </h1>

                {showViewSelect && viewOptions.length > 1 && (
                    <SelectInput
                        className="shrink-0"
                        options={viewOptions}
                        value={currentView}
                        onChange={onChangeView}
                    />
                )}

                {showGlobalPeriod && periodGroups.length > 0 && (
                    <GroupedPeriodSelect
                        className="shrink-0"
                        periodOptions={periodOptions}
                        value={globalPeriod}
                        placeholder={Craft.t('metrix', 'Date range')}
                        clearable
                        onChange={onGlobalPeriodChange}
                    />
                )}
            </div>

            {showHeaderActions && canManageViewLayouts && (
                <div className="flex gap-2 shrink-0 ms-auto">
                    <WidgetNew />
                    <WidgetLayoutSettings />
                </div>
            )}
        </header>
    );
};
