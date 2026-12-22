import { router } from '@inertiajs/react';
import AppLayout from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { Badge, ButtonLink, inputClass } from '@/components/ui';
import { statusClass } from '@/lib/format';
import { form as maintenanceForm, list as maintenanceListRoute } from '@/routes/maintenance';
import type { Paginated } from '@/types';

type ScheduleRow = {
    id: number;
    employee: { id: number | null; name: string | null; nik: string | null };
    location: string | null;
    department: string | null;
    item: { name: string | null; code: string | null };
    planned_date: string;
    planned_date_formatted: string;
    technician: string | null;
    status: string;
    status_label: string;
    has_draft: boolean;
};

type Filters = {
    search: string;
    period: string;
    location_id: number | null;
    technician_id: number | null;
    per_page: number;
};

type Props = {
    schedules: Paginated<ScheduleRow>;
    filters: Filters;
    options: {
        locations: { id: number; code: string; name: string; is_active: boolean }[];
        technicians: { id: number; username: string; email: string }[];
    };
};

const periods = [
    { value: '', label: 'Semua Jadwal' },
    { value: 'today', label: 'Hari Ini' },
    { value: 'week', label: 'Minggu Ini' },
    { value: 'quarter', label: 'Triwulan Ini' },
];

export default function MaintenanceList({ schedules, filters, options }: Props) {
    const applyPeriod = (period: string) => {
        router.get(maintenanceListRoute().url, { ...cleanFilters(filters), period: period || undefined }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        const next = { ...cleanFilters(filters), [key]: value === '' || value === null ? undefined : value };
        router.get(maintenanceListRoute().url, next, { preserveState: true, preserveScroll: true, replace: true });
    };

    const columns: Column<ScheduleRow>[] = [
        {
            key: 'employee',
            label: 'Pengguna',
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-800">{row.employee.name ?? '-'}</p>
                    <p className="text-xs text-slate-500">{row.employee.nik ?? '-'}</p>
                </div>
            ),
        },
        { key: 'location', label: 'Lokasi', render: (row) => row.location ?? '-' },
        { key: 'department', label: 'Departemen', render: (row) => row.department ?? '-' },
        {
            key: 'item',
            label: 'Aset',
            render: (row) => (
                <div>
                    <p className="text-slate-700">{row.item.name ?? '-'}</p>
                    <p className="font-mono text-[11px] text-slate-500">{row.item.code ?? '-'}</p>
                </div>
            ),
        },
        { key: 'planned_date', label: 'Tanggal Rencana', render: (row) => <span className="whitespace-nowrap">{row.planned_date_formatted}</span> },
        { key: 'technician', label: 'Teknisi', render: (row) => row.technician ?? '-' },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <div>
                    <Badge className={statusClass(row.status_label)}>{row.status_label}</Badge>
                    {row.has_draft && <p className="mt-1 text-[11px] text-amber-600">Draf tersimpan</p>}
                </div>
            ),
        },
        {
            key: 'actions',
            label: 'Action',
            render: (row) => (
                <ButtonLink
                    href={maintenanceForm(row.id).url}
                    variant={row.has_draft ? 'warning' : 'primary'}
                    className="px-2.5 py-1 text-xs"
                >
                    {row.has_draft ? 'Lanjutkan' : 'Mulai'}
                </ButtonLink>
            ),
        },
    ];

    return (
        <AppLayout title="List Maintenance" breadcrumb={['Maintenance']}>
            <div className="mb-3 flex flex-wrap gap-2">
                {periods.map((period) => (
                    <button
                        key={period.value || 'all'}
                        type="button"
                        onClick={() => applyPeriod(period.value)}
                        className={`rounded-full border px-3.5 py-1.5 text-sm font-medium transition ${
                            filters.period === period.value
                                ? 'border-blue-600 bg-blue-600 text-white'
                                : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50'
                        }`}
                    >
                        {period.label}
                    </button>
                ))}
            </div>

            <DataTable
                columns={columns}
                paginator={schedules}
                filters={{ ...filters }}
                url={maintenanceListRoute().url}
                searchPlaceholder="Cari pengguna, aset, lokasi..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter lokasi"
                            placeholder="Semua Lokasi"
                            value={filters.location_id ? String(filters.location_id) : ''}
                            onChange={(value) => applyFilter('location_id', value)}
                            options={options.locations.map((location) => ({ value: String(location.id), label: location.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter teknisi"
                            placeholder="Semua Teknisi"
                            value={filters.technician_id ? String(filters.technician_id) : ''}
                            onChange={(value) => applyFilter('technician_id', value)}
                            options={options.technicians.map((technician) => ({ value: String(technician.id), label: technician.username }))}
                        />
                        <span className={`${inputClass} hidden w-auto py-1.5 text-xs text-slate-400 lg:inline-block`}>
                            Diurutkan dari tanggal terdekat
                        </span>
                    </>
                }
            />
        </AppLayout>
    );
}

function cleanFilters(filters: Filters): Record<string, string | number> {
    const result: Record<string, string | number> = { per_page: filters.per_page };
    if (filters.search) result.search = filters.search;
    if (filters.period) result.period = filters.period;
    if (filters.location_id) result.location_id = filters.location_id;
    if (filters.technician_id) result.technician_id = filters.technician_id;

    return result;
}
