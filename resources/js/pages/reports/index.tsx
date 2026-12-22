import { router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import { DataTable, type Column } from '@/components/data-table';
import { Button, inputClass } from '@/components/ui';
import { buildQuery, formatRupiah } from '@/lib/format';
import { exportMethod as reportExport, index as reportIndex } from '@/routes/reports';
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

export default function ReportsIndex({ type, label, columns, rows, filters, reportTypes, canExport }: Props) {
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

    const applyDates = (event: FormEvent) => {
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
        className: column.key === 'assets' || column.key === 'notes' || column.key === 'holders' ? 'max-w-xs' : undefined,
        render: (row) => {
            const value = row[column.key];
            if (value === null || value === undefined || value === '') {
                return <span className="text-slate-400">-</span>;
            }
            if (column.key === 'total_value') {
                return formatRupiah(value as number);
            }
            if (typeof value === 'number') {
                return value.toLocaleString('id-ID');
            }
            if (column.key === 'assets' || column.key === 'notes' || column.key === 'holders') {
                return <span className="block max-w-xs truncate" title={String(value)}>{String(value)}</span>;
            }

            return String(value);
        },
    }));

    const exportParams = buildQuery(filters);
    const exportQuery = new URLSearchParams(Object.entries(exportParams).map(([key, value]) => [key, String(value)])).toString();
    const exportHref = exportQuery === '' ? reportExport({ type }).url : `${reportExport({ type }).url}?${exportQuery}`;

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
                        <select
                            aria-label="Jenis report"
                            className={`${inputClass} w-auto max-w-56 py-2`}
                            value={type}
                            onChange={(event) => switchType(event.target.value)}
                        >
                            {reportTypes.map((report) => (
                                <option key={report.value} value={report.value}>
                                    {report.label}
                                </option>
                            ))}
                        </select>
                        <form onSubmit={applyDates} className="flex flex-wrap items-center gap-1.5">
                            <input
                                type="date"
                                aria-label="Tanggal mulai"
                                value={dates.start}
                                onChange={(event) => setDates((prev) => ({ ...prev, start: event.target.value }))}
                                className={`${inputClass} w-auto py-1.5`}
                            />
                            <span className="text-xs text-slate-400">s/d</span>
                            <input
                                type="date"
                                aria-label="Tanggal akhir"
                                value={dates.end}
                                onChange={(event) => setDates((prev) => ({ ...prev, end: event.target.value }))}
                                className={`${inputClass} w-auto py-1.5`}
                            />
                            <Button type="submit" variant="secondary" className="py-1.5 text-xs">
                                Terapkan
                            </Button>
                        </form>
                    </>
                }
            />
        </AppLayout>
    );
}
