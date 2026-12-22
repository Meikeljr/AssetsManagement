import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { ConfirmDialog, FormModal } from '@/components/modal';
import { Badge, Button, Field, inputClass } from '@/components/ui';
import { buildQuery, statusClass } from '@/lib/format';
import { destroy, index, store, toggle, update } from '@/routes/employees';
import type { Paginated, SelectOption } from '@/types';

type EmployeeRow = {
    id: number;
    nik: string;
    name: string;
    department_id: number;
    affiliation_id: number;
    location_id: number;
    phone: string | null;
    email: string | null;
    is_active: boolean;
    holds_assets: boolean;
    next_maintenance: {
        id: number;
        planned_date: string;
        planned_date_formatted: string;
        item_name: string | null;
        status: string;
        status_label: string;
    } | null;
};

type Filters = {
    search: string;
    department_id: number | null;
    affiliation_id: number | null;
    location_id: number | null;
    status: string;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    employees: Paginated<EmployeeRow>;
    filters: Filters;
    options: {
        departments: SelectOption[];
        affiliations: SelectOption[];
        locations: SelectOption[];
    };
    canManage: boolean;
};

type FormData = {
    nik: string;
    name: string;
    department_id: string;
    affiliation_id: string;
    location_id: string;
    phone: string;
    email: string;
    is_active: boolean;
};

export default function EmployeesIndex({ employees, filters, options, canManage }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<EmployeeRow | null>(null);
    const [deleting, setDeleting] = useState<EmployeeRow | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const [togglingId, setTogglingId] = useState<number | null>(null);

    const form = useForm<FormData>({
        nik: '',
        name: '',
        department_id: '',
        affiliation_id: '',
        location_id: '',
        phone: '',
        email: '',
        is_active: true,
    });

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            buildQuery({ ...filters, [key]: value === '' || value === null ? undefined : value }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData({
            nik: '',
            name: '',
            department_id: '',
            affiliation_id: '',
            location_id: '',
            phone: '',
            email: '',
            is_active: true,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: EmployeeRow) => {
        setEditing(row);
        form.setData({
            nik: row.nik,
            name: row.name,
            department_id: String(row.department_id),
            affiliation_id: String(row.affiliation_id),
            location_id: String(row.location_id),
            phone: row.phone ?? '',
            email: row.email ?? '',
            is_active: row.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submit = () => {
        if (editing) {
            form.put(update(editing.id).url, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post(store().url, {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset();
                    setModalOpen(false);
                },
            });
        }
    };

    const confirmDelete = () => {
        if (!deleting) {
            return;
        }
        setDeleteProcessing(true);
        router.delete(destroy(deleting.id).url, {
            preserveScroll: true,
            onFinish: () => {
                setDeleteProcessing(false);
                setDeleting(null);
            },
        });
    };

    const handleToggle = (row: EmployeeRow) => {
        setTogglingId(row.id);
        router.post(toggle(row.id).url, {}, { preserveScroll: true, onFinish: () => setTogglingId(null) });
    };

    const columns: Column<EmployeeRow>[] = [
        {
            key: 'nik',
            label: 'NIK',
            sortable: true,
            render: (row) => <span className="font-mono text-xs text-slate-600">{row.nik}</span>,
        },
        {
            key: 'name',
            label: 'Nama',
            sortable: true,
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-800">{row.name}</p>
                    {row.holds_assets && <span className="mt-1 inline-block text-[11px] font-medium text-blue-600">Masih memegang aset</span>}
                </div>
            ),
        },
        {
            key: 'affiliation',
            label: 'Afiliasi',
            render: (row) => options.affiliations.find((item) => item.id === row.affiliation_id)?.name ?? '-',
        },
        {
            key: 'department',
            label: 'Departemen',
            render: (row) => options.departments.find((item) => item.id === row.department_id)?.name ?? '-',
        },
        {
            key: 'location',
            label: 'Lokasi',
            render: (row) => options.locations.find((item) => item.id === row.location_id)?.name ?? '-',
        },
        { key: 'phone', label: 'No HP', render: (row) => row.phone ?? '-' },
        { key: 'email', label: 'Email', render: (row) => row.email ?? '-' },
        {
            key: 'next_maintenance',
            label: 'Maintenance',
            render: (row) =>
                row.next_maintenance ? (
                    <div className="text-xs">
                        <p className="font-medium text-slate-700">{row.next_maintenance.planned_date_formatted}</p>
                        <p className="text-slate-500">{row.next_maintenance.item_name ?? '-'}</p>
                        <Badge className={`mt-1 ${statusClass(row.next_maintenance.status_label)}`}>{row.next_maintenance.status_label}</Badge>
                    </div>
                ) : (
                    <span className="text-slate-400">-</span>
                ),
        },
        {
            key: 'is_active',
            label: 'Status',
            sortable: true,
            render: (row) => (
                <Badge className={row.is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-500'}>
                    {row.is_active ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
        ...(canManage
            ? [
                  {
                      key: 'actions',
                      label: 'Action',
                      render: (row: EmployeeRow) => (
                          <div className="flex flex-wrap items-center gap-1.5">
                              <Button variant="primary" className="px-2.5 py-1 text-xs" onClick={() => openEdit(row)}>
                                  Edit
                              </Button>
                              <Button
                                  variant="secondary"
                                  className="px-2.5 py-1 text-xs"
                                  disabled={togglingId === row.id || (row.is_active && row.holds_assets)}
                                  title={row.is_active && row.holds_assets ? 'Pengguna yang masih memegang aset tidak dapat dinonaktifkan' : undefined}
                                  onClick={() => handleToggle(row)}
                              >
                                  {row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                              </Button>
                              <Button variant="danger" className="px-2.5 py-1 text-xs" onClick={() => setDeleting(row)}>
                                  Hapus
                              </Button>
                          </div>
                      ),
                  },
              ]
            : []),
    ];

    return (
        <AppLayout
            title="Pengguna"
            breadcrumb={['Master']}
            actions={
                canManage ? (
                    <Button onClick={openCreate}>
                        <span className="text-base leading-none">+</span> Tambah Pengguna
                    </Button>
                ) : undefined
            }
        >
            <DataTable
                columns={columns}
                paginator={employees}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari nama, NIK, email, no HP..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter departemen"
                            placeholder="Semua Departemen"
                            value={filters.department_id ? String(filters.department_id) : ''}
                            onChange={(value) => applyFilter('department_id', value)}
                            options={options.departments.map((item) => ({ value: String(item.id), label: item.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter afiliasi"
                            placeholder="Semua Afiliasi"
                            value={filters.affiliation_id ? String(filters.affiliation_id) : ''}
                            onChange={(value) => applyFilter('affiliation_id', value)}
                            options={options.affiliations.map((item) => ({ value: String(item.id), label: item.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter lokasi"
                            placeholder="Semua Lokasi"
                            value={filters.location_id ? String(filters.location_id) : ''}
                            onChange={(value) => applyFilter('location_id', value)}
                            options={options.locations.map((item) => ({ value: String(item.id), label: item.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter status"
                            placeholder="Semua Status"
                            value={filters.status}
                            onChange={(value) => applyFilter('status', value)}
                            options={[
                                { value: 'active', label: 'Aktif' },
                                { value: 'inactive', label: 'Nonaktif' },
                            ]}
                        />
                    </>
                }
            />

            <FormModal
                open={modalOpen}
                title={editing ? 'Edit Pengguna' : 'Tambah Pengguna'}
                onClose={() => setModalOpen(false)}
                onSubmit={submit}
                processing={form.processing}
                widthClass="max-w-2xl"
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="NIK" required error={form.errors.nik}>
                        <input className={inputClass} value={form.data.nik} onChange={(event) => form.setData('nik', event.target.value)} />
                    </Field>
                    <Field label="Nama" required error={form.errors.name}>
                        <input className={inputClass} value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
                    </Field>
                    <Field label="Departemen" required error={form.errors.department_id}>
                        <select className={inputClass} value={form.data.department_id} onChange={(event) => form.setData('department_id', event.target.value)}>
                            <option value="">Pilih departemen</option>
                            {options.departments.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Afiliasi" required error={form.errors.affiliation_id}>
                        <select className={inputClass} value={form.data.affiliation_id} onChange={(event) => form.setData('affiliation_id', event.target.value)}>
                            <option value="">Pilih afiliasi</option>
                            {options.affiliations.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Lokasi" required error={form.errors.location_id}>
                        <select className={inputClass} value={form.data.location_id} onChange={(event) => form.setData('location_id', event.target.value)}>
                            <option value="">Pilih lokasi</option>
                            {options.locations.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="No HP" error={form.errors.phone}>
                        <input className={inputClass} value={form.data.phone} onChange={(event) => form.setData('phone', event.target.value)} />
                    </Field>
                    <Field label="Email" error={form.errors.email} className="sm:col-span-2">
                        <input type="email" className={inputClass} value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />
                    </Field>
                </div>
                <label className="flex items-center gap-2 text-sm text-slate-700">
                    <input
                        type="checkbox"
                        className="h-4 w-4"
                        checked={form.data.is_active}
                        onChange={(event) => form.setData('is_active', event.target.checked)}
                    />
                    Pengguna aktif
                </label>
                {editing?.holds_assets && (
                    <p className="rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-700">
                        Pengguna ini masih memegang aset. Penonaktifan akan ditolak sampai semua aset dikembalikan.
                    </p>
                )}
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title="Hapus Pengguna"
                message={
                    <span>
                        Yakin ingin menghapus pengguna <strong>{deleting?.name}</strong>? Pengguna yang memiliki riwayat aset atau maintenance tidak dapat dihapus.
                    </span>
                }
                confirmLabel="Hapus"
                processing={deleteProcessing}
                onClose={() => setDeleting(null)}
                onConfirm={confirmDelete}
            />
        </AppLayout>
    );
}
