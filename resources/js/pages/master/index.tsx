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
import { buildQuery } from '@/lib/format';
import { destroy, index, store, toggle, update } from '@/routes/master';
import type { Paginated } from '@/types';

type MasterRow = {
    id: number;
    code?: string;
    name: string;
    is_active: boolean;
    contact?: string | null;
    phone?: string | null;
    email?: string | null;
    address?: string | null;
    is_used: boolean;
};

type Filters = {
    search: string;
    status: string;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    type: string;
    label: string;
    hasCode: boolean;
    isVendor: boolean;
    items: Paginated<MasterRow>;
    filters: Filters;
    canManage: boolean;
};

type FormData = {
    code: string;
    name: string;
    contact: string;
    phone: string;
    email: string;
    address: string;
    is_active: boolean;
};

export default function MasterIndex({
    type,
    label,
    hasCode,
    isVendor,
    items,
    filters,
    canManage,
}: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<MasterRow | null>(null);
    const [deleting, setDeleting] = useState<MasterRow | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const [togglingId, setTogglingId] = useState<number | null>(null);

    const form = useForm<FormData>({
        code: '',
        name: '',
        contact: '',
        phone: '',
        email: '',
        address: '',
        is_active: true,
    });

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index(type).url,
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
            code: '',
            name: '',
            contact: '',
            phone: '',
            email: '',
            address: '',
            is_active: true,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: MasterRow) => {
        setEditing(row);
        form.setData({
            code: row.code ?? '',
            name: row.name,
            contact: row.contact ?? '',
            phone: row.phone ?? '',
            email: row.email ?? '',
            address: row.address ?? '',
            is_active: row.is_active,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submit = () => {
        if (editing) {
            form.put(update({ type, id: editing.id }).url, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post(store(type).url, {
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
        router.delete(destroy({ type, id: deleting.id }).url, {
            preserveScroll: true,
            onFinish: () => {
                setDeleteProcessing(false);
                setDeleting(null);
            },
        });
    };

    const handleToggle = (row: MasterRow) => {
        setTogglingId(row.id);
        router.post(
            toggle({ type, id: row.id }).url,
            {},
            { preserveScroll: true, onFinish: () => setTogglingId(null) },
        );
    };

    const columns: Column<MasterRow>[] = [
        ...(hasCode
            ? [
                  {
                      key: 'code',
                      label: 'Kode',
                      sortable: true,
                      render: (row: MasterRow) => (
                          <span className="font-mono text-xs text-ink-600">
                              {row.code}
                          </span>
                      ),
                  },
              ]
            : []),
        {
            key: 'name',
            label: 'Nama',
            sortable: true,
            render: (row) => (
                <span className="font-medium text-ink-900">{row.name}</span>
            ),
        },
        ...(isVendor
            ? [
                  {
                      key: 'contact',
                      label: 'Kontak',
                      render: (row: MasterRow) => row.contact ?? '-',
                  },
                  {
                      key: 'phone',
                      label: 'Telepon',
                      render: (row: MasterRow) => row.phone ?? '-',
                  },
                  {
                      key: 'email',
                      label: 'Email',
                      render: (row: MasterRow) => row.email ?? '-',
                  },
                  {
                      key: 'address',
                      label: 'Alamat',
                      className: 'max-w-xs',
                      render: (row: MasterRow) => (
                          <span className="line-clamp-2">
                              {row.address ?? '-'}
                          </span>
                      ),
                  },
              ]
            : []),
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
                      render: (row: MasterRow) => (
                          <div className="flex flex-wrap items-center gap-1.5">
                              <ActionIconButton
                                  icon="edit"
                                  label={`Edit ${row.name}`}
                                  variant="primary"
                                  onClick={() => openEdit(row)}
                              />
                              <ActionIconButton
                                  icon="toggle"
                                  label={
                                      row.is_active
                                          ? `Nonaktifkan ${row.name}`
                                          : `Aktifkan ${row.name}`
                                  }
                                  variant="secondary"
                                  disabled={togglingId === row.id}
                                  onClick={() => handleToggle(row)}
                              />
                              <ActionIconButton
                                  icon="delete"
                                  label={`Hapus ${row.name}`}
                                  variant="danger"
                                  disabled={row.is_used}
                                  title={
                                      row.is_used
                                          ? 'Data sedang digunakan dan tidak dapat dihapus'
                                          : undefined
                                  }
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
            title={label}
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
                        Tambah {label}
                    </Button>
                ) : undefined
            }
        >
            <DataTable
                columns={columns}
                paginator={items}
                filters={{ ...filters }}
                url={index(type).url}
                searchPlaceholder={`Cari ${label.toLowerCase()}...`}
                extraFilters={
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
                }
            />

            <FormModal
                open={modalOpen}
                title={editing ? `Edit ${label}` : `Tambah ${label}`}
                onClose={() => setModalOpen(false)}
                onSubmit={submit}
                processing={form.processing}
                widthClass={isVendor ? 'max-w-2xl' : 'max-w-lg'}
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    {hasCode && (
                        <Field
                            label="Kode"
                            required
                            error={form.errors.code}
                            className={isVendor ? 'sm:col-span-2' : ''}
                        >
                            <input
                                className={inputClass}
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData('code', event.target.value)
                                }
                            />
                        </Field>
                    )}
                    <Field
                        label="Nama"
                        required
                        error={form.errors.name}
                        className={isVendor || !hasCode ? 'sm:col-span-2' : ''}
                    >
                        <input
                            className={inputClass}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </Field>
                    {isVendor && (
                        <>
                            <Field
                                label="Kontak (PIC)"
                                error={form.errors.contact}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data.contact}
                                    onChange={(event) =>
                                        form.setData(
                                            'contact',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Telepon" error={form.errors.phone}>
                                <input
                                    className={inputClass}
                                    value={form.data.phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'phone',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Email" error={form.errors.email}>
                                <input
                                    type="email"
                                    className={inputClass}
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Alamat"
                                error={form.errors.address}
                                className="sm:col-span-2"
                            >
                                <textarea
                                    className={`${inputClass} min-h-20`}
                                    value={form.data.address}
                                    onChange={(event) =>
                                        form.setData(
                                            'address',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </>
                    )}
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
                    Status aktif
                </label>
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title={`Hapus ${label}`}
                message={
                    <span>
                        Yakin ingin menghapus <strong>{deleting?.name}</strong>?
                        Data yang sudah dipakai pada transaksi atau pengguna
                        tidak dapat dihapus.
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
