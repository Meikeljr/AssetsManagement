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

export default function AccountsIndex({
    accounts,
    filters,
    roles,
    currentAccountId,
}: Props) {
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
        router.post(
            toggle(row.id).url,
            {},
            { preserveScroll: true, onFinish: () => setTogglingId(null) },
        );
    };

    const columns: Column<AccountRow>[] = [
        {
            key: 'username',
            label: 'Username',
            sortable: true,
            render: (row) => (
                <div>
                    <p className="font-medium text-ink-900">{row.username}</p>
                    {row.id === currentAccountId && (
                        <span className="text-[11px] font-medium text-ember-700">
                            Akun Anda
                        </span>
                    )}
                </div>
            ),
        },
        { key: 'email', label: 'Email', sortable: true },
        {
            key: 'role',
            label: 'Peran',
            sortable: true,
            render: (row) => (
                <Badge className="border-ink-200 bg-ink-50 text-ink-700">
                    {row.role_label}
                </Badge>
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
        { key: 'created_at', label: 'Dibuat' },
        {
            key: 'actions',
            label: 'Actions',
            render: (row) => (
                <div className="flex flex-wrap items-center gap-1.5">
                    <ActionIconButton
                        icon="edit"
                        label={`Edit akun ${row.username}`}
                        variant="primary"
                        onClick={() => openEdit(row)}
                    />
                    <ActionIconButton
                        icon="toggle"
                        label={
                            row.is_active
                                ? `Nonaktifkan akun ${row.username}`
                                : `Aktifkan akun ${row.username}`
                        }
                        variant="secondary"
                        disabled={
                            row.id === currentAccountId || togglingId === row.id
                        }
                        onClick={() => handleToggle(row)}
                    />
                    <ActionIconButton
                        icon="delete"
                        label={`Hapus akun ${row.username}`}
                        variant="danger"
                        disabled={row.id === currentAccountId}
                        onClick={() => setDeleting(row)}
                    />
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
                    Tambah Akun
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
                            options={roles.map((role) => ({
                                value: role.value,
                                label: role.label,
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
                title={editing ? 'Edit Akun Login' : 'Tambah Akun Login'}
                onClose={() => setModalOpen(false)}
                onSubmit={submit}
                processing={form.processing}
                widthClass="max-w-xl"
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Username"
                        required
                        error={form.errors.username}
                        hint="Huruf, angka, dash, underscore."
                    >
                        <input
                            className={inputClass}
                            value={form.data.username}
                            onChange={(event) =>
                                form.setData('username', event.target.value)
                            }
                            autoComplete="off"
                        />
                    </Field>
                    <Field label="Email" required error={form.errors.email}>
                        <input
                            type="email"
                            className={inputClass}
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            autoComplete="off"
                        />
                    </Field>
                    <Field label="Peran" required error={form.errors.role}>
                        <select
                            className={inputClass}
                            value={form.data.role}
                            onChange={(event) =>
                                form.setData('role', event.target.value)
                            }
                        >
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <div className="flex items-end pb-1">
                        <label className="flex min-h-11 items-center gap-2 text-sm text-ink-800">
                            <input
                                type="checkbox"
                                className="h-4 w-4"
                                checked={form.data.is_active}
                                onChange={(event) =>
                                    form.setData(
                                        'is_active',
                                        event.target.checked,
                                    )
                                }
                            />
                            Akun aktif
                        </label>
                    </div>
                    <Field
                        label={editing ? 'Password Baru' : 'Password'}
                        required={!editing}
                        error={form.errors.password}
                        hint={
                            editing
                                ? 'Kosongkan jika tidak mengubah password. Minimal 8 karakter.'
                                : 'Minimal 8 karakter.'
                        }
                    >
                        <input
                            type="password"
                            className={inputClass}
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                            autoComplete="new-password"
                        />
                    </Field>
                    <Field
                        label="Konfirmasi Password"
                        required={!editing}
                        error={form.errors.password_confirmation}
                    >
                        <input
                            type="password"
                            className={inputClass}
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    'password_confirmation',
                                    event.target.value,
                                )
                            }
                            autoComplete="new-password"
                        />
                    </Field>
                </div>
                {editing?.id === currentAccountId && (
                    <p className="rounded-md border border-ink-200 bg-paper-50 px-3 py-2 text-xs text-ink-700">
                        Anda tidak dapat menonaktifkan atau mengubah peran akun
                        sendiri melalui form ini.
                    </p>
                )}
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title="Hapus Akun Login"
                message={
                    <span>
                        Yakin ingin menghapus akun{' '}
                        <strong>{deleting?.username}</strong>?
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
