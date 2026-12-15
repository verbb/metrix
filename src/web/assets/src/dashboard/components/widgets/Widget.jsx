import { useState, useEffect } from 'react';

import { FadeIn } from '@components/FadeIn';

import { WidgetHeader } from '@dashboard/components/widgets/WidgetHeader';
import { WidgetLoading } from '@dashboard/components/widgets/WidgetLoading';
import { WidgetError } from '@dashboard/components/widgets/WidgetError';
import { WidgetEmpty } from '@dashboard/components/widgets/WidgetEmpty';

import useAppStore from '@dashboard/hooks/useAppStore';
import useWidgetStore from '@dashboard/hooks/useWidgetStore';

import { api, cn } from '@utils';

// The longest a Realtime widget waits between attempts after failures that could clear up by themselves.
const MAX_RETRY_DELAY = 5 * 60 * 1000;

/**
 * Wait the normal interval before the first attempt after a failure, then double the wait after each failure in a
 * row. A provider that's down isn't asked every few seconds, and a short drop still recovers on the next poll.
 */
function getRetryDelay(interval, failedPolls) {
    const delay = interval * (2 ** Math.min(Math.max(failedPolls - 1, 0), 16));

    return Math.min(delay, Math.max(interval, MAX_RETRY_DELAY));
}

export function Widget({
    widget,
    afterFetchData,
    renderContent,
    className,
}) {
    // Select single values so a change to another widget doesn't re-render this one.
    const realtimeInterval = useAppStore((state) => state.realtimeInterval);
    const fetchWidgetData = useWidgetStore((state) => state.fetchWidgetData);

    const {
        __id,
        loading,
        error,
        data,
        waitForData,
        chartData,
        failedPolls = 0,
    } = widget;

    useEffect(() => {
        if (waitForData || chartData || error || !data.id) {
            return;
        }

        fetchWidgetData(__id).then((responseData) => {
            if (afterFetchData) {
                afterFetchData(responseData);
            }
        });
    }, [__id, data.id, data.type, waitForData, chartData, error, fetchWidgetData, afterFetchData]);

    // Schedule the next realtime poll after the current request completes. After a failure that could clear up by
    // itself, try again with longer gaps until a poll succeeds, then go back to the normal interval. Any other failure
    // would only repeat itself, so polling stops until the widget is refreshed.
    useEffect(() => {
        if (data.type !== 'verbb\\metrix\\widgets\\Realtime') {
            return;
        }

        if (waitForData || (error && !error.retryable)) {
            return;
        }

        if (error) {
            const timer = setTimeout(() => {
                fetchWidgetData(__id, { retry: true }).then((responseData) => {
                    if (afterFetchData) {
                        afterFetchData(responseData);
                    }
                });
            }, getRetryDelay(realtimeInterval, failedPolls));

            return () => {
                return clearTimeout(timer);
            };
        }

        const interval = setInterval(() => {
            fetchWidgetData(__id).then((responseData) => {
                if (afterFetchData) {
                    afterFetchData(responseData);
                }
            });
        }, realtimeInterval);

        return () => {
            return clearInterval(interval);
        };
    }, [__id, data.period, waitForData, fetchWidgetData, afterFetchData, realtimeInterval, error, failedPolls]);

    return (
        <div className={cn('pane group flex h-full flex-col', className)}>
            <WidgetHeader widget={widget} />

            <div className="relative flex min-h-0 flex-1 flex-col">
                {loading && <WidgetLoading />}
                {error && <WidgetError error={error} />}

                <FadeIn className="flex min-h-0 flex-1 flex-col" show={!loading && !error}>
                    {chartData?.rows?.length ? (
                        <div key={data.type} className="flex min-h-0 flex-1 flex-col">
                            {renderContent(chartData)}
                        </div>
                    ) : (
                        <WidgetEmpty />
                    )}
                </FadeIn>
            </div>
        </div>
    );
}
