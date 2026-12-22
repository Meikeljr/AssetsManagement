import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { ConfirmDialog, FormModal } from '@/components/modal';
import { Badge, Button, Field, inputClass } from '@/components/ui';
import { buildQuery } from '@/lib/format';
import { destroy, index, store, toggle, update } from '@/routes/accounts';
import type { Paginated } from '@/types';

type AccountRow = {
    id: number;
    username: string;
    email: string;
    role: string;
    role_label: string;
    is_active: boolean;
    created_at: string | null;
};

type Filters = {
    search: string;
    role: string;
    status: string;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    accounts: Paginated<AccountRow>;
    filters: Filters;
    roles: { value: string; label: string }[];
    currentAccountId: number;
};

type FormData = {
    username: string;
    email: string;
    role: string;
    password: string;
    password_confirmation: string;
    is_active: boolean;
};

export default function AccountsIndex({ accounts, filters, roles, currentAccountId }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<AccountRow | null>(null);
    const [deleting, setDeleting] = useState<AccountRow | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const [togglingId, setTogglingId] = useState<number | null>(null);

    const form = useForm<FormData>({
        username: '',
        email: '',
        role: 'viewer',
        password: '',
        password_confirmation: '',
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
            username: '',
            email: '',
            role: 'viewer',
            password: '',
            password_confirmation: '',
            is_active: true,
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: AccountRow) => {
        setEditing(row);
        form.setData({
            username: row.username,
            email: row.email,
            role: row.role,
            password: '',
            password_confirmation: '',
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

    const handleToggle = (row: AccountRow) => {
        setTogglingId(row.id);
        router.post(toggle(row.id).url, {}, { preserveScroll: true, onFinish: () => setTogglingId(null) });
    };

    const columns: Column<AccountRow>[] = [
        {
            key: 'username',
            label: 'Username',
            sortable: true,
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-800">{row.username}</p>
                    {row.id === currentAccountId && <span className="text-[11px] text-blue-600">Akun Anda</span>}
                </div>
            ),
        },
        { key: 'email', label: 'Email', sortable: true },
        {
            key: 'role',
            label: 'Peran',
            sortable: true,
            render: (row) => <Badge className="border-blue-200 bg-blue-50 text-blue-700">{row.role_label}</Badge>,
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
        { key: 'created_at', label: 'Dibuat' },
        {
            key: 'actions',
            label: 'Action',
            render: (row) => (
                <div className="flex flex-wrap items-center gap-1.5">
                    <Button variant="primary" className="px-2.5 py-1 text-xs" onClick={() => openEdit(row)}>
                        Edit
                    </Button>
                    <Button
                        variant="secondary"
                        className="px-2.5 py-1 text-xs"
                        disabled={row.id === currentAccountId || togglingId === row.id}
                        onClick={() => handleToggle(row)}
                    >
                        {row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </Button>
                    <Button
                        variant="danger"
                        className="px-2.5 py-1 text-xs"
                        disabled={row.id === currentAccountId}
                        onClick={() => setDeleting(row)}
                    >
                        Hapus
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <AppLayout
            title="Akun Login"
            breadcrumb={['Master']}
            actions={
                <Button onClick={openCreate}>
                    <span className="text-base leading-none">+</span> Tambah Akun
                </Button>
            }
        >
            <DataTable
                columns={columns}
                paginator={accounts}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari username atau email..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter peran"
                            placeholder="Semua Peran"
                            value={filters.role}
                            onChange={(value) => applyFilter('role', value)}
                            options={roles.map((role) => ({ value: role.value, label: role.label }))}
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
                title={editing ? 'Edit Akun Login' : 'Tambah Akun Login'}
                onClose={() => setModalOpen(false)}
                onSubmit={submit}
                processing={form.processing}
                widthClass="max-w-xl"
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Username" required error={form.errors.username} hint="Huruf, angka, dash, underscore.">
                        <input
                            className={inputClass}
                            value={form.data.username}
                            onChange={(event) => form.setData('username', event.target.value)}
                            autoComplete="off"
                        />
                    </Field>
                    <Field label="Email" required error={form.errors.email}>
                        <input
                            type="email"
                            className={inputClass}
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            autoComplete="off"
                        />
                    </Field>
                    <Field label="Peran" required error={form.errors.role}>
                        <select className={inputClass} value={form.data.role} onChange={(event) => form.setData('role', event.target.value)}>
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <div className="flex items-end pb-2">
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                className="h-4 w-4"
                                checked={form.data.is_active}
                                onChange={(event) => form.setData('is_active', event.target.checked)}
                            />
                            Akun aktif
                        </label>
                    </div>
                    <Field
                        label={editing ? 'Password Baru' : 'Password'}
                        required={!editing}
                        error={form.errors.password}
                        hint={editing ? 'Kosongkan jika tidak mengubah password. Minimal 8 karakter.' : 'Minimal 8 karakter.'}
                    >
                        <input
                            type="password"
                            className={inputClass}
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            autoComplete="new-password"
                        />
                    </Field>
                    <Field label="Konfirmasi Password" required={!editing} error={form.errors.password_confirmation}>
                        <input
                            type="password"
                            className={inputClass}
                            value={form.data.password_confirmation}
                            onChange={(event) => form.setData('password_confirmation', event.target.value)}
                            autoComplete="new-password"
                        />
                    </Field>
                </div>
                {editing?.id === currentAccountId && (
                    <p className="rounded-md bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri melalui form ini.
                    </p>
                )}
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title="Hapus Akun Login"
                message={
                    <span>
                        Yakin ingin menghapus akun <strong>{deleting?.username}</strong>?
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
