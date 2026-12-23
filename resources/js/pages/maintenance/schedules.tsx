import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { FormModal } from '@/components/modal';
import {
    ActionIconButton,
    ActionIconLink,
    Alert,
    Badge,
    Button,
    Field,
    inputClass,
} from '@/components/ui';
import { statusClass } from '@/lib/format';
import { index, store, update } from '@/routes/maintenance/schedules';
import { form as maintenanceForm } from '@/routes/maintenance';
import type { Paginated } from '@/types';

type ScheduleRow = {
    id: number;
    employee: { id: number | null; name: string | null };
    location: string | null;
    department: string | null;
    item: { id: number | null; name: string | null; code: string | null };
    planned_date: string;
    planned_date_formatted: string;
    technician: { id: number; username: string } | null;
    year: number;
    quarter: number;
    status: string;
    status_label: string;
    is_locked: boolean;
};

type Filters = {
    search: string;
    year: number | null;
    quarter: number | null;
    location_id: number | null;
    per_page: number;
};

type Props = {
    schedules: Paginated<ScheduleRow>;
    filters: Filters;
    options: {
        years: number[];
        locations: {
            id: number;
            code: string;
            name: string;
            is_active: boolean;
        }[];
        technicians: { id: number; username: string; email: string }[];
    };
    canManage: boolean;
};

type CreateFormData = {
    year: string;
    quarter: string;
    location_id: string;
    planned_date: string;
    technician_id: string;
};

type EditFormData = {
    planned_date: string;
    technician_id: string;
};

const today = () => new Date().toISOString().slice(0, 10);

export default function MaintenanceSchedules({
    schedules,
    filters,
    options,
    canManage,
}: Props) {
    const currentYear = new Date().getFullYear();
    const currentQuarter = Math.ceil((new Date().getMonth() + 1) / 3);
    const [createOpen, setCreateOpen] = useState(false);
    const [editing, setEditing] = useState<ScheduleRow | null>(null);

    const createForm = useForm<CreateFormData>({
        year: String(currentYear),
        quarter: String(currentQuarter),
        location_id: '',
        planned_date: today(),
        technician_id: '',
    });

    const editForm = useForm<EditFormData>({
        planned_date: '',
        technician_id: '',
    });

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            {
                ...(filters.search ? { search: filters.search } : {}),
                ...(filters.year ? { year: filters.year } : {}),
                ...(filters.quarter ? { quarter: filters.quarter } : {}),
                ...(filters.location_id
                    ? { location_id: filters.location_id }
                    : {}),
                per_page: filters.per_page,
                ...(key === 'search'
                    ? { search: value || undefined }
                    : key === 'year'
                      ? { year: value || undefined }
                      : key === 'quarter'
                        ? { quarter: value || undefined }
                        : key === 'location_id'
                          ? { location_id: value || undefined }
                          : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openCreate = () => {
        createForm.setData({
            year: String(currentYear),
            quarter: String(currentQuarter),
            location_id: '',
            planned_date: today(),
            technician_id: '',
        });
        createForm.clearErrors();
        setCreateOpen(true);
    };

    const submitCreate = () => {
        createForm.post(store().url, {
            preserveScroll: true,
            onSuccess: () => setCreateOpen(false),
        });
    };

    const openEdit = (row: ScheduleRow) => {
        setEditing(row);
        editForm.setData({
            planned_date: row.planned_date,
            technician_id: row.technician ? String(row.technician.id) : '',
        });
        editForm.clearErrors();
    };

    const submitEdit = () => {
        if (!editing) {
            return;
        }
        editForm.put(update(editing.id).url, {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    const columns: Column<ScheduleRow>[] = [
        {
            key: 'employee',
            label: 'Pengguna',
            render: (row) => (
                <div>
                    <p className="font-medium text-ink-900">
                        {row.employee.name ?? '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'location',
            label: 'Lokasi',
            render: (row) => row.location ?? '-',
        },
        {
            key: 'department',
            label: 'Departemen',
            render: (row) => row.department ?? '-',
        },
        {
            key: 'item',
            label: 'Aset',
            render: (row) => (
                <div>
                    <p className="text-ink-800">{row.item.name ?? '-'}</p>
                    <p className="font-mono text-[11px] text-ink-600">
                        {row.item.code ?? '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'planned_date',
            label: 'Tanggal Rencana',
            render: (row) => (
                <div>
                    <p className="whitespace-nowrap text-ink-800">
                        {row.planned_date_formatted}
                    </p>
                    <p className="numeric text-[11px] text-ink-600">
                        {row.year} / Q{row.quarter}
                    </p>
                </div>
            ),
        },
        {
            key: 'technician',
            label: 'Teknisi',
            render: (row) => row.technician?.username ?? '-',
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <Badge className={statusClass(row.status_label)}>
                    {row.status_label}
                </Badge>
            ),
        },
        {
            key: 'actions',
            label: 'Actions',
            render: (row) => (
                <div className="flex flex-wrap items-center gap-1.5">
                    {canManage && (
                        <ActionIconButton
                            icon="edit"
                            label={`Edit jadwal maintenance ${row.employee.name ?? ''}`}
                            variant="primary"
                            disabled={row.is_locked}
                            title={
                                row.is_locked
                                    ? 'Jadwal terkunci karena sudah direalisasikan'
                                    : undefined
                            }
                            onClick={() => openEdit(row)}
                        />
                    )}
                    {!row.is_locked && (
                        <ActionIconLink
                            href={maintenanceForm(row.id).url}
                            icon="form"
                            label={`Buka form maintenance ${row.employee.name ?? ''}`}
                            variant="secondary"
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout
            title="Jadwal Maintenance"
            breadcrumb={['Maintenance']}
            actions={
                canManage ? (
                    <Button onClick={openCreate}>
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            className="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Buat Jadwal Massal
                    </Button>
                ) : undefined
            }
        >
            <DataTable
                columns={columns}
                paginator={schedules}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari pengguna, aset, lokasi..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter tahun"
                            placeholder="Semua Tahun"
                            value={filters.year ? String(filters.year) : ''}
                            onChange={(value) => applyFilter('year', value)}
                            options={options.years.map((year) => ({
                                value: String(year),
                                label: String(year),
                            }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter triwulan"
                            placeholder="Semua Triwulan"
                            value={
                                filters.quarter ? String(filters.quarter) : ''
                            }
                            onChange={(value) => applyFilter('quarter', value)}
                            options={[
                                { value: '1', label: 'Q1 (Jan - Mar)' },
                                { value: '2', label: 'Q2 (Apr - Jun)' },
                                { value: '3', label: 'Q3 (Jul - Sep)' },
                                { value: '4', label: 'Q4 (Okt - Des)' },
                            ]}
                        />
                        <FilterSelect
                            ariaLabel="Filter lokasi"
                            placeholder="Semua Lokasi"
                            value={
                                filters.location_id
                                    ? String(filters.location_id)
                                    : ''
                            }
                            onChange={(value) =>
                                applyFilter('location_id', value)
                            }
                            options={options.locations.map((location) => ({
                                value: String(location.id),
                                label: location.name,
                            }))}
                        />
                    </>
                }
            />

            <FormModal
                open={createOpen}
                title="Buat Jadwal Massal"
                onClose={() => setCreateOpen(false)}
                onSubmit={submitCreate}
                processing={createForm.processing}
                submitLabel="Buat Jadwal"
                widthClass="max-w-xl"
            >
                <Alert tone="neutral">
                    Jadwal dibuat untuk semua pengguna aktif di lokasi terpilih
                    yang sedang memegang aset. Satu aset hanya memiliki satu
                    jadwal per triwulan; jadwal yang sudah ada akan dilewati.
                </Alert>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Tahun"
                        required
                        error={createForm.errors.year}
                    >
                        <input
                            type="number"
                            className={inputClass}
                            value={createForm.data.year}
                            onChange={(event) =>
                                createForm.setData('year', event.target.value)
                            }
                            min={2000}
                            max={2100}
                        />
                    </Field>
                    <Field
                        label="Triwulan"
                        required
                        error={createForm.errors.quarter}
                    >
                        <select
                            className={inputClass}
                            value={createForm.data.quarter}
                            onChange={(event) =>
                                createForm.setData(
                                    'quarter',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="1">Q1 (Jan - Mar)</option>
                            <option value="2">Q2 (Apr - Jun)</option>
                            <option value="3">Q3 (Jul - Sep)</option>
                            <option value="4">Q4 (Okt - Des)</option>
                        </select>
                    </Field>
                    <Field
                        label="Lokasi Pengguna"
                        required
                        error={createForm.errors.location_id}
                    >
                        <select
                            className={inputClass}
                            value={createForm.data.location_id}
                            onChange={(event) =>
                                createForm.setData(
                                    'location_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Pilih lokasi</option>
                            {options.locations.map((location) => (
                                <option key={location.id} value={location.id}>
                                    {location.code} - {location.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        label="Tanggal Rencana"
                        required
                        error={createForm.errors.planned_date}
                    >
                        <input
                            type="date"
                            className={inputClass}
                            value={createForm.data.planned_date}
                            onChange={(event) =>
                                createForm.setData(
                                    'planned_date',
                                    event.target.value,
                                )
                            }
                        />
                    </Field>
                    <Field
                        label="Teknisi"
                        error={createForm.errors.technician_id}
                        className="sm:col-span-2"
                    >
                        <select
                            className={inputClass}
                            value={createForm.data.technician_id}
                            onChange={(event) =>
                                createForm.setData(
                                    'technician_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Belum ditentukan</option>
                            {options.technicians.map((technician) => (
                                <option
                                    key={technician.id}
                                    value={technician.id}
                                >
                                    {technician.username} ({technician.email})
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>
            </FormModal>

            <FormModal
                open={editing !== null}
                title="Edit Jadwal Maintenance"
                onClose={() => setEditing(null)}
                onSubmit={submitEdit}
                processing={editForm.processing}
                widthClass="max-w-lg"
            >
                {editing && (
                    <Alert tone="neutral">
                        {editing.employee.name} / {editing.item.name} (
                        {editing.item.code}) / {editing.year} Q{editing.quarter}
                    </Alert>
                )}
                <Field
                    label="Tanggal Rencana"
                    required
                    error={editForm.errors.planned_date}
                >
                    <input
                        type="date"
                        className={inputClass}
                        value={editForm.data.planned_date}
                        onChange={(event) =>
                            editForm.setData('planned_date', event.target.value)
                        }
                    />
                </Field>
                <Field label="Teknisi" error={editForm.errors.technician_id}>
                    <select
                        className={inputClass}
                        value={editForm.data.technician_id}
                        onChange={(event) =>
                            editForm.setData(
                                'technician_id',
                                event.target.value,
                            )
                        }
                    >
                        <option value="">Belum ditentukan</option>
                        {options.technicians.map((technician) => (
                            <option key={technician.id} value={technician.id}>
                                {technician.username} ({technician.email})
                            </option>
                        ))}
                    </select>
                </Field>
            </FormModal>
        </AppLayout>
    );
}
