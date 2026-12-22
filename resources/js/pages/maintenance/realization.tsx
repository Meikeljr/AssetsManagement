import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { Modal } from '@/components/modal';
import { Badge, Button, Card } from '@/components/ui';
import { buildQuery, statusClass } from '@/lib/format';
import { exportMethod as realizationExport, index, show as realizationShow } from '@/routes/maintenance/realization';
import type { Paginated } from '@/types';

type RealizationRow = {
    id: number;
    employee_name: string | null;
    employee_nik: string | null;
    location: string | null;
    department: string | null;
    item_name: string | null;
    item_code: string | null;
    planned_date: string;
    planned_date_formatted: string;
    realization_date: string | null;
    realization_date_formatted: string | null;
    technician: string | null;
    status: string;
    status_label: string;
    timeliness: string;
    has_record: boolean;
};

type Filters = {
    search: string;
    year: number | null;
    quarter: number | null;
    location_id: number | null;
    employee_id: number | null;
    technician_id: number | null;
    status: string;
    per_page: number;
};

type Props = {
    rows: Paginated<RealizationRow>;
    filters: Filters;
    summary: {
        total: number;
        done: number;
        percentage: number;
        late: number;
    };
    options: {
        locations: { id: number; code: string; name: string; is_active: boolean }[];
        employees: { id: number; name: string; nik: string }[];
        technicians: { id: number; username: string }[];
        years: number[];
    };
    canExport: boolean;
};

type CheckDetail = { key: string; label: string; result: string | null; note: string | null };

type DetailResponse = {
    schedule: {
        id: number;
        employee: string | null;
        location: string | null;
        department: string | null;
        item: string | null;
        item_code: string | null;
        planned_date: string;
        technician: string | null;
        status_label: string;
    };
    record: {
        id: number;
        ip_address: string | null;
        os: string | null;
        record_date: string | null;
        scanner_app: string | null;
        found: number | null;
        removed: number | null;
        issues: string | null;
        action: string | null;
        notes: string | null;
        user_consent: boolean;
        submitted_at: string | null;
        submitted_by: string | null;
        hardware: CheckDetail[];
        os_prep: CheckDetail[];
    } | null;
};

export default function MaintenanceRealization({ rows, filters, summary, options, canExport }: Props) {
    const [detail, setDetail] = useState<DetailResponse | null>(null);
    const [detailOpen, setDetailOpen] = useState(false);
    const [detailLoadingId, setDetailLoadingId] = useState<number | null>(null);

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            buildQuery({ ...filters, [key]: value === '' || value === null ? undefined : value }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openDetail = (id: number) => {
        setDetailLoadingId(id);
        fetch(realizationShow(id).url, { headers: { Accept: 'application/json' } })
            .then((response) => response.json() as Promise<DetailResponse>)
            .then((data) => {
                setDetail(data);
                setDetailOpen(true);
            })
            .finally(() => setDetailLoadingId(null));
    };

    const exportQuery = new URLSearchParams(
        Object.entries(buildQuery(filters)).map(([key, value]) => [key, String(value)]),
    ).toString();
    const exportHref = exportQuery === '' ? realizationExport().url : `${realizationExport().url}?${exportQuery}`;

    const columns: Column<RealizationRow>[] = [
        {
            key: 'employee_name',
            label: 'Pengguna',
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-800">{row.employee_name ?? '-'}</p>
                    <p className="text-xs text-slate-500">{row.employee_nik ?? '-'}</p>
                </div>
            ),
        },
        { key: 'location', label: 'Lokasi', render: (row) => row.location ?? '-' },
        {
            key: 'item',
            label: 'Aset',
            render: (row) => (
                <div>
                    <p className="text-slate-700">{row.item_name ?? '-'}</p>
                    <p className="font-mono text-[11px] text-slate-500">{row.item_code ?? '-'}</p>
                </div>
            ),
        },
        { key: 'planned_date', label: 'Tanggal Rencana', render: (row) => <span className="whitespace-nowrap">{row.planned_date_formatted}</span> },
        {
            key: 'realization_date',
            label: 'Tanggal Realisasi',
            render: (row) => <span className="whitespace-nowrap">{row.realization_date_formatted ?? '-'}</span>,
        },
        { key: 'technician', label: 'Teknisi', render: (row) => row.technician ?? '-' },
        {
            key: 'status',
            label: 'Status',
            render: (row) => <Badge className={statusClass(row.status_label)}>{row.status_label}</Badge>,
        },
        {
            key: 'timeliness',
            label: 'Ketepatan Waktu',
            render: (row) =>
                row.timeliness === '-' ? (
                    <span className="text-slate-400">-</span>
                ) : (
                    <Badge className={statusClass(row.timeliness)}>{row.timeliness}</Badge>
                ),
        },
        {
            key: 'actions',
            label: 'Action',
            render: (row) => (
                <Button variant="secondary" className="px-2.5 py-1 text-xs" disabled={detailLoadingId === row.id} onClick={() => openDetail(row.id)}>
                    {detailLoadingId === row.id ? 'Memuat...' : 'Lihat Detail'}
                </Button>
            ),
        },
    ];

    return (
        <AppLayout title="Report Realisasi Maintenance" breadcrumb={['Maintenance']} actions={canExport ? <ExportButton href={exportHref} /> : undefined}>
            <div className="space-y-4">
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500 uppercase">Total Jadwal</p>
                        <p className="mt-1 text-2xl font-bold text-slate-800">{summary.total.toLocaleString('id-ID')}</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500 uppercase">Selesai</p>
                        <p className="mt-1 text-2xl font-bold text-emerald-600">{summary.done.toLocaleString('id-ID')}</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500 uppercase">Persentase Realisasi</p>
                        <p className="mt-1 text-2xl font-bold text-blue-600">{Number(summary.percentage).toFixed(1)}%</p>
                        <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div className="h-full rounded-full bg-blue-500" style={{ width: `${Math.min(100, Number(summary.percentage))}%` }} />
                        </div>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-medium text-slate-500 uppercase">Terlambat</p>
                        <p className="mt-1 text-2xl font-bold text-red-600">{summary.late.toLocaleString('id-ID')}</p>
                    </Card>
                </div>

                <DataTable
                    columns={columns}
                    paginator={rows}
                    filters={{ ...filters }}
                    url={index().url}
                    searchPlaceholder="Cari pengguna, aset, lokasi, teknisi..."
                    extraFilters={
                        <>
                            <FilterSelect
                                ariaLabel="Filter tahun"
                                placeholder="Semua Tahun"
                                value={filters.year ? String(filters.year) : ''}
                                onChange={(value) => applyFilter('year', value)}
                                options={options.years.map((year) => ({ value: String(year), label: String(year) }))}
                            />
                            <FilterSelect
                                ariaLabel="Filter triwulan"
                                placeholder="Semua Triwulan"
                                value={filters.quarter ? String(filters.quarter) : ''}
                                onChange={(value) => applyFilter('quarter', value)}
                                options={[
                                    { value: '1', label: 'Q1' },
                                    { value: '2', label: 'Q2' },
                                    { value: '3', label: 'Q3' },
                                    { value: '4', label: 'Q4' },
                                ]}
                            />
                            <FilterSelect
                                ariaLabel="Filter lokasi"
                                placeholder="Semua Lokasi"
                                value={filters.location_id ? String(filters.location_id) : ''}
                                onChange={(value) => applyFilter('location_id', value)}
                                options={options.locations.map((location) => ({ value: String(location.id), label: location.name }))}
                            />
                            <FilterSelect
                                ariaLabel="Filter pengguna"
                                placeholder="Semua Pengguna"
                                value={filters.employee_id ? String(filters.employee_id) : ''}
                                onChange={(value) => applyFilter('employee_id', value)}
                                options={options.employees.map((employee) => ({ value: String(employee.id), label: `${employee.name} (${employee.nik})` }))}
                            />
                            <FilterSelect
                                ariaLabel="Filter teknisi"
                                placeholder="Semua Teknisi"
                                value={filters.technician_id ? String(filters.technician_id) : ''}
                                onChange={(value) => applyFilter('technician_id', value)}
                                options={options.technicians.map((technician) => ({ value: String(technician.id), label: technician.username }))}
                            />
                            <FilterSelect
                                ariaLabel="Filter status"
                                placeholder="Semua Status"
                                value={filters.status}
                                onChange={(value) => applyFilter('status', value)}
                                options={[
                                    { value: 'scheduled', label: 'Terjadwal' },
                                    { value: 'draft', label: 'Draf' },
                                    { value: 'done', label: 'Selesai' },
                                    { value: 'late', label: 'Terlambat' },
                                ]}
                            />
                        </>
                    }
                />
            </div>

            <Modal open={detailOpen} title="Detail Hasil Pemeriksaan" onClose={() => setDetailOpen(false)} widthClass="max-w-3xl">
                {detail && (
                    <div className="space-y-4 text-sm">
                        <div className="grid gap-3 rounded-lg bg-slate-50 p-3 sm:grid-cols-2">
                            <div>
                                <p className="text-xs text-slate-500 uppercase">Pengguna</p>
                                <p className="font-medium text-slate-800">{detail.schedule.employee ?? '-'}</p>
                                <p className="text-xs text-slate-500">
                                    {detail.schedule.location ?? '-'} · {detail.schedule.department ?? '-'}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-slate-500 uppercase">Aset</p>
                                <p className="font-medium text-slate-800">{detail.schedule.item ?? '-'}</p>
                                <p className="font-mono text-xs text-slate-500">{detail.schedule.item_code ?? '-'}</p>
                            </div>
                            <div>
                                <p className="text-xs text-slate-500 uppercase">Tanggal Rencana</p>
                                <p className="font-medium text-slate-800">{detail.schedule.planned_date}</p>
                            </div>
                            <div>
                                <p className="text-xs text-slate-500 uppercase">Teknisi / Status</p>
                                <p className="font-medium text-slate-800">
                                    {detail.schedule.technician ?? '-'} · {detail.schedule.status_label}
                                </p>
                            </div>
                        </div>

                        {!detail.record ? (
                            <div className="rounded-lg border border-slate-200 bg-slate-50 px-4 py-8 text-center text-slate-500">
                                Belum ada form maintenance yang disubmit untuk jadwal ini.
                            </div>
                        ) : (
                            <>
                                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    <InfoItem label="IP Address" value={detail.record.ip_address} />
                                    <InfoItem label="Sistem Operasi" value={detail.record.os} />
                                    <InfoItem label="Tanggal Pemeriksaan" value={detail.record.record_date} />
                                    <InfoItem label="Disubmit" value={detail.record.submitted_at} />
                                    <InfoItem label="Disubmit Oleh" value={detail.record.submitted_by} />
                                    <InfoItem label="Persetujuan Pengguna" value={detail.record.user_consent ? 'Sudah disetujui' : 'Belum'} />
                                </div>

                                <div className="grid gap-4 lg:grid-cols-2">
                                    <DetailChecklist title="Hardware Diagnostic" rows={detail.record.hardware} />
                                    <DetailChecklist title="OS Service Preparation" rows={detail.record.os_prep} />
                                </div>

                                <div>
                                    <h3 className="mb-2 font-semibold text-slate-800">Virus & Spyware Scan</h3>
                                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                        <InfoItem label="Scanner" value={detail.record.scanner_app} />
                                        <InfoItem label="Found" value={detail.record.found !== null ? String(detail.record.found) : null} />
                                        <InfoItem label="Removed" value={detail.record.removed !== null ? String(detail.record.removed) : null} />
                                        <InfoItem label="Issues" value={detail.record.issues} />
                                    </div>
                                    <div className="mt-2 grid gap-3 sm:grid-cols-2">
                                        <InfoItem label="Action" value={detail.record.action} />
                                        <InfoItem label="Technical Notes" value={detail.record.notes} />
                                    </div>
                                </div>
                            </>
                        )}
                    </div>
                )}
            </Modal>
        </AppLayout>
    );
}

function InfoItem({ label, value }: { label: string; value: string | null | undefined }) {
    return (
        <div>
            <p className="text-xs text-slate-500 uppercase">{label}</p>
            <p className="font-medium text-slate-800">{value || '-'}</p>
        </div>
    );
}

function DetailChecklist({ title, rows }: { title: string; rows: CheckDetail[] }) {
    return (
        <div className="overflow-hidden rounded-lg border border-slate-200">
            <div className="border-b border-slate-200 bg-slate-50 px-3 py-2 font-semibold text-slate-700">{title}</div>
            <table className="w-full text-left text-xs">
                <tbody className="divide-y divide-slate-100">
                    {rows.map((row) => (
                        <tr key={row.key}>
                            <td className="px-3 py-2 text-slate-600">{row.label}</td>
                            <td className="px-3 py-2 font-medium text-slate-800">{row.result ?? '-'}</td>
                            <td className="px-3 py-2 text-slate-500">{row.note ?? ''}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
