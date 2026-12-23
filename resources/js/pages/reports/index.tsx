import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import {
    DataTable,
    DateRangeFilter,
    type Column,
} from '@/components/data-table';
import { inputClass } from '@/components/ui';
import { buildQuery, formatRupiah, withQuery } from '@/lib/format';
import {
    exportMethod as reportExport,
    index as reportIndex,
} from '@/routes/reports';
import type { Paginated } from '@/types';

type ReportColumn = { key: string; label: string; sortable?: boolean };
type ReportRow = Record<string, unknown>;

type Filters = {
    search: string;
    start: string | null;
    end: string | null;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    type: string;
    label: string;
    columns: ReportColumn[];
    rows: Paginated<ReportRow>;
    filters: Filters;
    reportTypes: { value: string; label: string }[];
    canExport: boolean;
};

export default function ReportsIndex({
    type,
    label,
    columns,
    rows,
    filters,
    reportTypes,
    canExport,
}: Props) {
    const [dates, setDates] = useState({
        start: filters.start ?? '',
        end: filters.end ?? '',
    });

    const switchType = (nextType: string) => {
        router.get(
            reportIndex(nextType).url,
            buildQuery({
                search: filters.search,
                start: filters.start,
                end: filters.end,
                per_page: filters.per_page,
            }),
            { preserveState: false },
        );
    };

    const applyDates = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            reportIndex(type).url,
            buildQuery({
                ...filters,
                start: dates.start || undefined,
                end: dates.end || undefined,
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const tableColumns: Column<ReportRow>[] = columns.map((column) => ({
        key: column.key,
        label: column.label,
        sortable: column.sortable,
        className:
            column.key === 'assets' ||
            column.key === 'notes' ||
            column.key === 'holders'
                ? 'max-w-xs'
                : undefined,
        render: (row) => {
            const value = row[column.key];
            if (value === null || value === undefined || value === '') {
                return <span className="text-ink-500">-</span>;
            }
            if (column.key === 'total_value') {
                return formatRupiah(value as number);
            }
            if (typeof value === 'number') {
                return value.toLocaleString('id-ID');
            }
            if (
                column.key === 'assets' ||
                column.key === 'notes' ||
                column.key === 'holders'
            ) {
                return (
                    <span
                        className="block max-w-xs truncate"
                        title={String(value)}
                    >
                        {String(value)}
                    </span>
                );
            }

            return String(value);
        },
    }));

    const exportHref = withQuery(reportExport({ type }).url, filters);

    return (
        <AppLayout
            title={label}
            breadcrumb={['Report']}
            actions={canExport ? <ExportButton href={exportHref} /> : undefined}
        >
            <DataTable
                columns={tableColumns}
                paginator={rows}
                filters={{ ...filters }}
                url={reportIndex(type).url}
                searchPlaceholder="Cari data report..."
                emptyMessage="Tidak ada data pada filter ini."
                extraFilters={
                    <>
                        <label className="flex w-full flex-col gap-1.5">
                            <span className="text-sm font-medium text-ink-800">
                                Jenis report
                            </span>
                            <select
                                className={`${inputClass} h-9 min-h-9 rounded-lg border-ink-200 px-3 text-sm`}
                                value={type}
                                onChange={(event) =>
                                    switchType(event.target.value)
                                }
                            >
                                {reportTypes.map((report) => (
                                    <option
                                        key={report.value}
                                        value={report.value}
                                    >
                                        {report.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <DateRangeFilter
                            startLabel="Tanggal mulai"
                            endLabel="Tanggal akhir"
                            startFilterKey="start"
                            endFilterKey="end"
                            startValue={dates.start}
                            endValue={dates.end}
                            onStartChange={(value) =>
                                setDates((previous) => ({
                                    ...previous,
                                    start: value,
                                }))
                            }
                            onEndChange={(value) =>
                                setDates((previous) => ({
                                    ...previous,
                                    end: value,
                                }))
                            }
                            onSubmit={applyDates}
                        />
                    </>
                }
            />
        </AppLayout>
    );
}
