import {
    useState, useCallback, useEffect, useRef,
} from 'react';

import { WIDGET_ICONS } from '@icons/widgetIcons';

import { Button } from '@verbb/plugin-kit-react/components/Button';
import { Icon } from '@verbb/plugin-kit-react/components/Icon';

import { WidgetLarge } from '@dashboard/components/widgets/WidgetLarge';

import {
    api, cn, format, chartFormat, WIDGET_HEIGHT, sort, TABLE_ROW_BAR_COLOR,
} from '@utils';
import { getValueDirection } from '@utils/direction';

const BASE_MAX_ITEMS = WIDGET_HEIGHT - 5;

/**
 * The rows of one page. The widget's height is fixed, so names that wrap can need more room than there is. The rows then
 * scroll, which keeps the page buttons in the widget. They only get a tab stop while they scroll, for the arrow keys, and
 * the table's label so a screen reader can name it.
 */
const TableRows = ({ label, children }) => {
    const containerRef = useRef(null);
    const contentRef = useRef(null);
    const [isScrollable, setIsScrollable] = useState(false);

    useEffect(() => {
        const measure = () => {
            const { scrollHeight, clientHeight } = containerRef.current;
            setIsScrollable(scrollHeight > clientHeight);
        };

        measure();

        const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(measure);
        observer?.observe(containerRef.current);
        observer?.observe(contentRef.current);

        return () => observer?.disconnect();
    }, []);

    return (
        <div
            ref={containerRef}
            role="rowgroup"
            aria-label={isScrollable ? label : undefined}
            tabIndex={isScrollable ? 0 : undefined}
            className="flex-1 min-h-0 overflow-y-auto"
        >
            <div ref={contentRef} className="flex-grow flex flex-col gap-1 overflow-hidden">
                {children}
            </div>
        </div>
    );
};

export const TableWidget = (props) => {
    const { widget } = props;
    const tableLabel = widget.data?.displayTitle || widget.data?.metricLabel || Craft.t('metrix', 'Analytics report');

    const [currentPage, setCurrentPage] = useState(0);
    const [sortConfig, setSortConfig] = useState({ key: null, direction: 'asc' });

    // Extra header lines (subtitle) steal vertical room from rows + pagination.
    const maxItems = widget.data?.subtitle
        ? Math.max(1, BASE_MAX_ITEMS - 1)
        : BASE_MAX_ITEMS;

    function renderContent(data) {
        const totalPages = Math.ceil(data.rows.length / maxItems) || 1;
        const hasPagination = data.rows.length > maxItems;
        const safePage = Math.min(currentPage, totalPages - 1);

        function sortRows(rows) {
            if (!sortConfig.key) {
                return rows;
            }

            const colIndex = data.cols.findIndex((col) => {
                return col.id === sortConfig.key;
            });

            const colType = data.cols[colIndex]?.type;

            if (colIndex === -1 || !colType) {
                return rows;
            }

            // Use the sort utility for type-aware sorting
            return [...rows].sort((a, b) => {
                return sort([a[colIndex], b[colIndex]], colType, sortConfig.direction);
            });
        }

        function getPaginatedRows() {
            const sortedRows = sortRows(data.rows);
            const start = safePage * maxItems;
            const end = start + maxItems;

            return sortedRows.slice(start, end);
        }

        function handleSort(colId) {
            setSortConfig((prev) => {
                if (prev.key === colId) {
                    // Toggle direction
                    return {
                        key: colId,
                        direction: prev.direction === 'asc' ? 'desc' : 'asc',
                    };
                }

                // Set new column as sorted (default to ascending)
                return { key: colId, direction: 'asc' };
            });
        }

        function barWidth(rowValue, colIndex, allRows) {
            const maxVal = Math.max(...allRows.map((row) => {
                return row[colIndex];
            }));

            if (maxVal === 0) {
                return 0;
            }

            return (rowValue / maxVal) * 100;
        }

        function Bar({ row, colIndex, children }) {
            const width = barWidth(row[colIndex], colIndex, data.rows);

            return (
                <div className="w-full h-full relative">
                    <div
                        className="absolute top-0 start-0 h-full rounded metrix-table-row-bar"
                        style={{ width: `${width}%`, backgroundColor: TABLE_ROW_BAR_COLOR }}
                    ></div>

                    {children}
                </div>
            );
        }

        function renderRow(row) {
            return (
                <div key={row[0]} role="row" className="flex w-full">
                    {data.cols.map((col, index) => {
                        return (
                            <div
                                key={col.id}
                                role="cell"
                                className={
                                    index === 0
                                        ? 'flex-grow w-full overflow-hidden'
                                        : 'text-end items-center justify-end flex w-16 min-w-16'
                                }
                            >
                                {index === 0 ? (
                                    <Bar row={row} colIndex={1}>
                                        <div className="flex justify-start px-2 py-1.5 group text-sm relative z-[1] break-all w-full">
                                            {/* The wrapper shrinks to the value, so an LTR path still sits at the start of an RTL cell. */}
                                            <div className="max-w-max w-full flex items-center md:overflow-hidden">
                                                <span className="w-full md:truncate" dir={getValueDirection(row[index])}>{row[index]}</span>
                                            </div>
                                        </div>
                                    </Bar>
                                ) : (
                                    <span className="text-sm text-end w-full">
                                        {format(row[index], chartFormat(col, 'label'))}
                                    </span>
                                )}
                            </div>
                        );
                    })}
                </div>
            );
        }

        return (
            <div className="h-full flex flex-col">
                <div
                    role="table"
                    aria-label={tableLabel}
                    className="flex flex-1 flex-col min-h-0"
                >
                    <div role="rowgroup" className="my-2">
                        <div role="row" className="pt-3 w-full font-medium text-xs tracking-wide text-gray-550 flex items-center">
                            {data.cols.map((col, index) => (
                                <div
                                    key={col.id}
                                    role="columnheader"
                                    aria-sort={sortConfig.key === col.id ? (sortConfig.direction === 'asc' ? 'ascending' : 'descending') : 'none'}
                                    className={index === 0 ? 'flex-grow truncate' : 'text-end'}
                                >
                                    <button
                                        type="button"
                                        className={cn('cursor-pointer w-full', index === 0 ? 'text-start' : 'text-end')}
                                        onClick={() => handleSort(col.id)}
                                    >
                                        <span>{col.label}</span>
                                    </button>
                                </div>
                            ))}
                        </div>
                    </div>

                    {/* The key starts a new page or sort order at its first row. */}
                    <TableRows key={`${safePage}-${sortConfig.key}-${sortConfig.direction}`} label={tableLabel}>
                        {getPaginatedRows().map(renderRow)}
                    </TableRows>
                </div>

                {hasPagination && (
                    <div className="flex gap-2 mx-auto flex-shrink-0">
                        <Button
                            variant="outline"
                            aria-label={Craft.t('metrix', 'Previous page')}
                            disabled={safePage === 0}
                            onClick={() => setCurrentPage((prev) => Math.max(Math.min(prev, totalPages - 1) - 1, 0))}
                        >
                            <Icon icon="chevron-left" />
                        </Button>

                        <Button
                            variant="outline"
                            aria-label={Craft.t('metrix', 'Next page')}
                            disabled={safePage >= totalPages - 1}
                            onClick={() => setCurrentPage((prev) => Math.min(prev + 1, totalPages - 1))}
                        >
                            <Icon icon="chevron-right" />
                        </Button>
                    </div>
                )}
            </div>
        );
    }

    return <WidgetLarge className="h-widget-2" renderContent={renderContent} {...props} />;
};

TableWidget.meta = {
    name: 'Table',
    icon: WIDGET_ICONS.table,
};
