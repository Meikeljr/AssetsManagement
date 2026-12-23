import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { ConfirmDialog, FormModal } from '@/components/modal';
import {
    ActionIconButton,
    Badge,
    Button,
    Field,
    inputClass,
} from '@/components/ui';
import { buildQuery, statusClass } from '@/lib/format';
import { destroy, index, store, toggle, update } from '@/routes/employees';
import type { Paginated, SelectOption } from '@/types';

type EmployeeRow = {
    id: number;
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
    name: string;
    department_id: string;
    affiliation_id: string;
    location_id: string;
    phone: string;
    email: string;
    is_active: boolean;
};

export default function EmployeesIndex({
    employees,
    filters,
    options,
    canManage,
}: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<EmployeeRow | null>(null);
    const [deleting, setDeleting] = useState<EmployeeRow | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const [togglingId, setTogglingId] = useState<number | null>(null);

    const form = useForm<FormData>({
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
            buildQuery({
                ...filters,
                [key]: value === '' || value === null ? undefined : value,
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData({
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
        router.post(
            toggle(row.id).url,
            {},
            { preserveScroll: true, onFinish: () => setTogglingId(null) },
        );
    };

    const columns: Column<EmployeeRow>[] = [
        {
            key: 'name',
            label: 'Nama',
            sortable: true,
            render: (row) => (
                <div>
                    <p className="font-medium text-ink-900">{row.name}</p>
                    {row.holds_assets && (
                        <span className="mt-1 inline-block text-[11px] font-medium text-ember-700">
                            Masih memegang aset
                        </span>
                    )}
                </div>
            ),
        },
        {
            key: 'affiliation',
            label: 'Afiliasi',
            render: (row) =>
                options.affiliations.find(
                    (item) => item.id === row.affiliation_id,
                )?.name ?? '-',
        },
        {
            key: 'department',
            label: 'Departemen',
            render: (row) =>
                options.departments.find(
                    (item) => item.id === row.department_id,
                )?.name ?? '-',
        },
        {
            key: 'location',
            label: 'Lokasi',
            render: (row) =>
                options.locations.find((item) => item.id === row.location_id)
                    ?.name ?? '-',
        },
        { key: 'phone', label: 'No HP', render: (row) => row.phone ?? '-' },
        { key: 'email', label: 'Email', render: (row) => row.email ?? '-' },
        {
            key: 'next_maintenance',
            label: 'Maintenance',
            render: (row) =>
                row.next_maintenance ? (
                    <div className="text-xs">
                        <p className="font-medium text-ink-800">
                            {row.next_maintenance.planned_date_formatted}
                        </p>
                        <p className="mt-0.5 text-ink-600">
                            {row.next_maintenance.item_name ?? '-'}
                        </p>
                        <Badge
                            className={`mt-1 ${statusClass(row.next_maintenance.status_label)}`}
                        >
                            {row.next_maintenance.status_label}
                        </Badge>
                    </div>
                ) : (
                    <span className="text-ink-500">-</span>
                ),
        },
        {
            key: 'is_active',
            label: 'Status',
            sortable: true,
            render: (row) => (
                <Badge
                    className={
                        row.is_active
                            ? 'border-moss-200 bg-moss-50 text-moss-800'
                            : 'border-ink-200 bg-ink-50 text-ink-600'
                    }
                >
                    {row.is_active ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
        ...(canManage
            ? [
                  {
                      key: 'actions',
                      label: 'Actions',
                      render: (row: EmployeeRow) => (
                          <div className="flex flex-wrap items-center gap-1.5">
                              <ActionIconButton
                                  icon="edit"
                                  label={`Edit pengguna ${row.name}`}
                                  variant="primary"
                                  onClick={() => openEdit(row)}
                              />
                              <ActionIconButton
                                  icon="toggle"
                                  label={
                                      row.is_active
                                          ? `Nonaktifkan pengguna ${row.name}`
                                          : `Aktifkan pengguna ${row.name}`
                                  }
                                  variant="secondary"
                                  disabled={
                                      togglingId === row.id ||
                                      (row.is_active && row.holds_assets)
                                  }
                                  title={
                                      row.is_active && row.holds_assets
                                          ? 'Pengguna yang masih memegang aset tidak dapat dinonaktifkan'
                                          : undefined
                                  }
                                  onClick={() => handleToggle(row)}
                              />
                              <ActionIconButton
                                  icon="delete"
                                  label={`Hapus pengguna ${row.name}`}
                                  variant="danger"
                                  onClick={() => setDeleting(row)}
                              />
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
                        Tambah Pengguna
                    </Button>
                ) : undefined
            }
        >
            <DataTable
                columns={columns}
                paginator={employees}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari nama, email, no HP..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter departemen"
                            placeholder="Semua Departemen"
                            value={
                                filters.department_id
                                    ? String(filters.department_id)
                                    : ''
                            }
                            onChange={(value) =>
                                applyFilter('department_id', value)
                            }
                            options={options.departments.map((item) => ({
                                value: String(item.id),
                                label: item.name,
                            }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter afiliasi"
                            placeholder="Semua Afiliasi"
                            value={
                                filters.affiliation_id
                                    ? String(filters.affiliation_id)
                                    : ''
                            }
                            onChange={(value) =>
                                applyFilter('affiliation_id', value)
                            }
                            options={options.affiliations.map((item) => ({
                                value: String(item.id),
                                label: item.name,
                            }))}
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
                            options={options.locations.map((item) => ({
                                value: String(item.id),
                                label: item.name,
                            }))}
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
                    <Field label="Nama" required error={form.errors.name}>
                        <input
                            className={inputClass}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Departemen"
                        required
                        error={form.errors.department_id}
                    >
                        <select
                            className={inputClass}
                            value={form.data.department_id}
                            onChange={(event) =>
                                form.setData(
                                    'department_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Pilih departemen</option>
                            {options.departments.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        label="Afiliasi"
                        required
                        error={form.errors.affiliation_id}
                    >
                        <select
                            className={inputClass}
                            value={form.data.affiliation_id}
                            onChange={(event) =>
                                form.setData(
                                    'affiliation_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Pilih afiliasi</option>
                            {options.affiliations.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        label="Lokasi"
                        required
                        error={form.errors.location_id}
                    >
                        <select
                            className={inputClass}
                            value={form.data.location_id}
                            onChange={(event) =>
                                form.setData('location_id', event.target.value)
                            }
                        >
                            <option value="">Pilih lokasi</option>
                            {options.locations.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="No HP" error={form.errors.phone}>
                        <input
                            className={inputClass}
                            value={form.data.phone}
                            onChange={(event) =>
                                form.setData('phone', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Email"
                        error={form.errors.email}
                        className="sm:col-span-2"
                    >
                        <input
                            type="email"
                            className={inputClass}
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                        />
                    </Field>
                </div>
                <label className="flex min-h-11 items-center gap-2 text-sm text-ink-800">
                    <input
                        type="checkbox"
                        className="h-4 w-4"
                        checked={form.data.is_active}
                        onChange={(event) =>
                            form.setData('is_active', event.target.checked)
                        }
                    />
                    Pengguna aktif
                </label>
                {editing?.holds_assets && (
                    <p className="rounded-md border border-ember-200 bg-ember-50 px-3 py-2 text-xs text-ember-800">
                        Pengguna ini masih memegang aset. Penonaktifan akan
                        ditolak sampai semua aset dikembalikan.
                    </p>
                )}
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title="Hapus Pengguna"
                message={
                    <span>
                        Yakin ingin menghapus pengguna{' '}
                        <strong>{deleting?.name}</strong>? Pengguna yang
                        memiliki riwayat aset atau maintenance tidak dapat
                        dihapus.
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
