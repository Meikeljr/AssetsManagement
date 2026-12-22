import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState, type FormEvent } from 'react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { FormModal } from '@/components/modal';
import { Badge, Button, Field, inputClass } from '@/components/ui';
import { buildQuery, statusClass } from '@/lib/format';
import { exportMethod as mutationsExport, index, options as mutationOptionsRoute, returnMethod as mutationReturn, store, updateGroup } from '@/routes/mutations';
import { cancel as cancelTransaction } from '@/routes/mutations/transaction';
import type { AuthAccount, Paginated } from '@/types';

type MutationItem = {
    id: number;
    item_id: number;
    name: string | null;
    code: string | null;
    item_group: string | null;
    employee_id: number;
    employee: string | null;
    affiliation: string | null;
    from_employee: string | null;
    is_active: boolean;
    is_cancelled: boolean;
    notes: string | null;
    mutation_date: string;
    mutation_date_formatted: string;
};

type ActiveItem = {
    id: number;
    item_id: number;
    name: string | null;
    code: string | null;
    item_group: string | null;
};

type MutationRow = {
    no: number;
    transaction_no: string;
    type: string | null;
    type_label: string;
    employee: string | null;
    employee_id: number | null;
    affiliation: string | null;
    mutation_date: string;
    mutation_date_formatted: string;
    notes: string | null;
    item_groups: string[];
    items: MutationItem[];
    active_mutation_ids: number[];
    active_items: ActiveItem[];
    status: 'active' | 'completed' | 'cancelled';
};

type Filters = {
    search: string;
    employee_id: number | null;
    type: string;
    status: string;
    date_start: string | null;
    date_end: string | null;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    mutations: Paginated<MutationRow>;
    filters: Filters;
    employees: { id: number; name: string; nik: string }[];
    typeOptions: { value: string; label: string }[];
    canManage: boolean;
};

type SelectItemOption = {
    id: number;
    code: string;
    name: string;
    item_group: string | null;
    holder_name: string | null;
    holder_id: number | null;
};

type OptionsResponse = {
    employees: { id: number; name: string; nik: string; affiliation: string | null }[];
    items: SelectItemOption[];
};

const inputDate = () => new Date().toISOString().slice(0, 10);

export default function MutationsIndex({ mutations, filters, employees, typeOptions, canManage }: Props) {
    const page = usePage<{ auth: { account: AuthAccount | null } }>();
    const canAdd = Boolean(page.props.auth.account?.can?.add_mutation);

    const [createOpen, setCreateOpen] = useState(false);
    const [itemSearch, setItemSearch] = useState('');
    const [itemOptions, setItemOptions] = useState<SelectItemOption[]>([]);
    const [selectedItems, setSelectedItems] = useState<Record<number, SelectItemOption>>({});
    const [loadingOptions, setLoadingOptions] = useState(false);
    const [dateFilters, setDateFilters] = useState({
        date_start: filters.date_start ?? '',
        date_end: filters.date_end ?? '',
    });

    const [editTarget, setEditTarget] = useState<MutationRow | null>(null);
    const [cancelTarget, setCancelTarget] = useState<MutationRow | null>(null);
    const [returnTarget, setReturnTarget] = useState<MutationRow | null>(null);

    const createForm = useForm<{
        type: 'handover' | 'transfer';
        employee_id: string;
        mutation_date: string;
        notes: string;
        item_ids: number[];
    }>({
        type: 'handover',
        employee_id: '',
        mutation_date: inputDate(),
        notes: '',
        item_ids: [],
    });

    const editForm = useForm<{
        mutation_date: string;
        notes: string;
        employee_id: string;
        reason: string;
    }>({
        mutation_date: '',
        notes: '',
        employee_id: '',
        reason: '',
    });

    const cancelForm = useForm<{ reason: string }>({ reason: '' });

    const returnForm = useForm<{
        mutation_ids: number[];
        damaged_ids: number[];
        mutation_date: string;
        notes: string;
    }>({
        mutation_ids: [],
        damaged_ids: [],
        mutation_date: inputDate(),
        notes: '',
    });

    useEffect(() => {
        if (!createOpen) {
            return;
        }
        let cancelled = false;
        setLoadingOptions(true);
        const timer = window.setTimeout(() => {
            const params = new URLSearchParams({ type: createForm.data.type, search: itemSearch });
            fetch(`${mutationOptionsRoute().url}?${params.toString()}`, { headers: { Accept: 'application/json' } })
                .then((response) => response.json() as Promise<OptionsResponse>)
                .then((data) => {
                    if (!cancelled) {
                        setItemOptions(data.items);
                        setLoadingOptions(false);
                    }
                })
                .catch(() => {
                    if (!cancelled) {
                        setItemOptions([]);
                        setLoadingOptions(false);
                    }
                });
        }, 250);

        return () => {
            cancelled = true;
            window.clearTimeout(timer);
        };
    }, [createOpen, createForm.data.type, itemSearch]);

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            buildQuery({ ...filters, [key]: value === '' || value === null ? undefined : value }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const applyDateFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            index().url,
            buildQuery({
                ...filters,
                date_start: dateFilters.date_start || undefined,
                date_end: dateFilters.date_end || undefined,
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const exportHref = (() => {
        const query = buildQuery(filters);
        const qs = new URLSearchParams(Object.entries(query).map(([key, value]) => [key, String(value)])).toString();

        return qs === '' ? mutationsExport().url : `${mutationsExport().url}?${qs}`;
    })();

    const openCreate = () => {
        createForm.setData({
            type: 'handover',
            employee_id: '',
            mutation_date: inputDate(),
            notes: '',
            item_ids: [],
        });
        createForm.clearErrors();
        setSelectedItems({});
        setItemOptions([]);
        setItemSearch('');
        setCreateOpen(true);
    };

    const toggleItem = (item: SelectItemOption) => {
        const exists = createForm.data.item_ids.includes(item.id);
        const nextIds = exists ? createForm.data.item_ids.filter((id) => id !== item.id) : [...createForm.data.item_ids, item.id];
        createForm.setData('item_ids', nextIds);
        setSelectedItems((previous) => {
            const next = { ...previous };
            if (exists) {
                delete next[item.id];
            } else {
                next[item.id] = item;
            }

            return next;
        });
    };

    const submitCreate = () => {
        createForm.post(store().url, {
            preserveScroll: true,
            onSuccess: () => {
                setCreateOpen(false);
                createForm.reset();
                setSelectedItems({});
            },
        });
    };

    const openEdit = (row: MutationRow) => {
        setEditTarget(row);
        editForm.setData({
            mutation_date: row.mutation_date,
            notes: row.notes ?? '',
            employee_id: row.employee_id ? String(row.employee_id) : '',
            reason: '',
        });
        editForm.clearErrors();
    };

    const submitEdit = () => {
        if (!editTarget) {
            return;
        }
        editForm.put(updateGroup(editTarget.transaction_no).url, {
            preserveScroll: true,
            onSuccess: () => setEditTarget(null),
        });
    };

    const openCancel = (row: MutationRow) => {
        setCancelTarget(row);
        cancelForm.setData('reason', '');
        cancelForm.clearErrors();
    };

    const submitCancel = () => {
        if (!cancelTarget) {
            return;
        }
        cancelForm.post(cancelTransaction(cancelTarget.transaction_no).url, {
            preserveScroll: true,
            onSuccess: () => setCancelTarget(null),
        });
    };

    const openReturn = (row: MutationRow) => {
        setReturnTarget(row);
        returnForm.setData({
            mutation_ids: row.active_items.map((item) => item.id),
            damaged_ids: [],
            mutation_date: inputDate(),
            notes: '',
        });
        returnForm.clearErrors();
    };

    const toggleReturnId = (id: number) => {
        const exists = returnForm.data.mutation_ids.includes(id);
        const next = exists ? returnForm.data.mutation_ids.filter((value) => value !== id) : [...returnForm.data.mutation_ids, id];
        returnForm.setData((data) => ({
            ...data,
            mutation_ids: next,
            damaged_ids: exists ? data.damaged_ids.filter((value) => value !== id) : data.damaged_ids,
        }));
    };

    const toggleDamagedId = (id: number) => {
        const exists = returnForm.data.damaged_ids.includes(id);
        returnForm.setData((data) => ({
            ...data,
            mutation_ids: exists || data.mutation_ids.includes(id) ? data.mutation_ids : [...data.mutation_ids, id],
            damaged_ids: exists ? data.damaged_ids.filter((value) => value !== id) : [...data.damaged_ids, id],
        }));
    };

    const submitReturn = () => {
        if (!returnTarget || returnTarget.active_items.length === 0) {
            return;
        }
        returnForm.post(mutationReturn(returnTarget.active_items[0].id).url, {
            preserveScroll: true,
            onSuccess: () => setReturnTarget(null),
        });
    };

    const statusMeta = (status: MutationRow['status']) => {
        switch (status) {
            case 'active':
                return { label: 'Aktif', className: 'border-blue-200 bg-blue-100 text-blue-700' };
            case 'completed':
                return { label: 'Selesai', className: 'border-emerald-200 bg-emerald-100 text-emerald-700' };
            case 'cancelled':
                return { label: 'Dibatalkan', className: 'border-red-200 bg-red-100 text-red-700' };
            default:
                return { label: status, className: statusClass(status) };
        }
    };

    const columns: Column<MutationRow>[] = [
        {
            key: 'transaction_no',
            label: 'No. Transaksi',
            sortable: true,
            render: (row) => (
                <div>
                    <span className="font-mono text-xs font-semibold text-slate-700">{row.transaction_no}</span>
                    <p className="mt-1 text-[11px] text-slate-500">{row.type_label}</p>
                </div>
            ),
        },
        {
            key: 'employee',
            label: 'Pengguna',
            render: (row) => <span className="font-medium text-slate-800">{row.employee ?? '-'}</span>,
        },
        { key: 'affiliation', label: 'Afiliasi', render: (row) => row.affiliation ?? '-' },
        {
            key: 'item_groups',
            label: 'Item Group',
            render: (row) => (
                <ul className="list-inside list-disc space-y-0.5 text-xs text-slate-600">
                    {row.item_groups.map((group, index) => (
                        <li key={`${group}-${index}`}>{group}</li>
                    ))}
                </ul>
            ),
        },
        {
            key: 'items',
            label: 'Item',
            render: (row) => (
                <ul className="list-inside list-disc space-y-0.5 text-xs text-slate-700">
                    {row.items.map((item) => (
                        <li key={item.id} className={item.is_cancelled ? 'text-slate-400 line-through' : ''}>
                            {item.name} ({item.code})
                            {item.from_employee && <span className="ml-1 text-slate-400">dari {item.from_employee}</span>}
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            key: 'mutation_date',
            label: 'Tanggal Mutasi',
            sortable: true,
            render: (row) => <span className="whitespace-nowrap">{row.mutation_date_formatted}</span>,
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => {
                const meta = statusMeta(row.status);
                return <Badge className={meta.className}>{meta.label}</Badge>;
            },
        },
        {
            key: 'actions',
            label: 'Actions',
            render: (row) => {
                if (!canManage || row.status === 'cancelled') {
                    return <span className="text-slate-400">-</span>;
                }

                return (
                    <div className="flex flex-wrap items-center gap-1.5">
                        {row.active_items.length > 0 && (
                            <>
                                <Button variant="warning" className="px-2.5 py-1 text-xs" onClick={() => openReturn(row)}>
                                    Kembalikan
                                </Button>
                                <Button
                                    variant="secondary"
                                    className="px-2.5 py-1 text-xs text-red-600"
                                    onClick={() => openCancel(row)}
                                >
                                    Batalkan
                                </Button>
                            </>
                        )}
                        <Button variant="primary" className="px-2.5 py-1 text-xs" onClick={() => openEdit(row)}>
                            Edit
                        </Button>
                    </div>
                );
            },
        },
    ];

    const selectedList = Object.values(selectedItems);

    return (
        <AppLayout
            title="Mutasi Item"
            breadcrumb={['Transaksi Item']}
            actions={
                <>
                    <ExportButton href={exportHref} />
                    {canAdd && (
                        <Button onClick={openCreate}>
                            <span className="text-base leading-none">+</span> Mutasi
                        </Button>
                    )}
                </>
            }
        >
            <DataTable
                columns={columns}
                paginator={mutations}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari no. transaksi, pengguna, item, kode..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter pengguna"
                            placeholder="Semua Pengguna"
                            value={filters.employee_id ? String(filters.employee_id) : ''}
                            onChange={(value) => applyFilter('employee_id', value)}
                            options={employees.map((employee) => ({ value: String(employee.id), label: `${employee.name} (${employee.nik})` }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter jenis mutasi"
                            placeholder="Semua Jenis"
                            value={filters.type}
                            onChange={(value) => applyFilter('type', value)}
                            options={typeOptions.map((option) => ({ value: option.value, label: option.label }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter status mutasi"
                            placeholder="Semua Status"
                            value={filters.status}
                            onChange={(value) => applyFilter('status', value)}
                            options={[
                                { value: 'active', label: 'Aktif' },
                                { value: 'returned', label: 'Dikembalikan' },
                                { value: 'cancelled', label: 'Dibatalkan' },
                            ]}
                        />
                        <form onSubmit={applyDateFilters} className="flex flex-wrap items-center gap-1.5">
                            <input
                                type="date"
                                aria-label="Tanggal mutasi mulai"
                                value={dateFilters.date_start}
                                onChange={(event) => setDateFilters((prev) => ({ ...prev, date_start: event.target.value }))}
                                className={`${inputClass} w-auto py-1.5`}
                            />
                            <span className="text-xs text-slate-400">s/d</span>
                            <input
                                type="date"
                                aria-label="Tanggal mutasi sampai"
                                value={dateFilters.date_end}
                                onChange={(event) => setDateFilters((prev) => ({ ...prev, date_end: event.target.value }))}
                                className={`${inputClass} w-auto py-1.5`}
                            />
                            <Button type="submit" variant="secondary" className="py-1.5 text-xs">
                                Terapkan
                            </Button>
                        </form>
                    </>
                }
            />

            <FormModal
                open={createOpen}
                title="Tambah Mutasi Item"
                onClose={() => setCreateOpen(false)}
                onSubmit={submitCreate}
                processing={createForm.processing}
                widthClass="max-w-3xl"
            >
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Jenis Mutasi" required error={createForm.errors.type}>
                        <select
                            className={inputClass}
                            value={createForm.data.type}
                            onChange={(event) => {
                                const value = event.target.value as 'handover' | 'transfer';
                                createForm.setData((data) => ({ ...data, type: value, item_ids: [] }));
                                setSelectedItems({});
                                setItemOptions([]);
                            }}
                        >
                            <option value="handover">Serah Terima (Available → Used)</option>
                            <option value="transfer">Pindah Pengguna (Used → Used)</option>
                        </select>
                    </Field>
                    <Field label="Tanggal Mutasi" required error={createForm.errors.mutation_date}>
                        <input
                            type="date"
                            className={inputClass}
                            value={createForm.data.mutation_date}
                            onChange={(event) => createForm.setData('mutation_date', event.target.value)}
                        />
                    </Field>
                    <Field label="Pengguna Tujuan" required error={createForm.errors.employee_id} className="sm:col-span-2">
                        <select
                            className={inputClass}
                            value={createForm.data.employee_id}
                            onChange={(event) => createForm.setData('employee_id', event.target.value)}
                        >
                            <option value="">Pilih pengguna</option>
                            {employees.map((employee) => (
                                <option key={employee.id} value={employee.id}>
                                    {employee.name} ({employee.nik})
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Catatan" error={createForm.errors.notes} className="sm:col-span-2">
                        <textarea
                            className={`${inputClass} min-h-20`}
                            value={createForm.data.notes}
                            onChange={(event) => createForm.setData('notes', event.target.value)}
                            placeholder="Catatan opsional"
                        />
                    </Field>
                </div>

                <div>
                    <div className="mb-2 flex items-center justify-between">
                        <span className="text-sm font-medium text-slate-700">
                            Pilih Item <span className="text-red-500">*</span>
                        </span>
                        <span className="text-xs text-slate-500">{createForm.data.item_ids.length} item dipilih</span>
                    </div>
                    {createForm.errors.item_ids && (
                        <div className="mb-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                            {createForm.errors.item_ids}
                        </div>
                    )}
                    <input
                        type="search"
                        className={`${inputClass} mb-2`}
                        placeholder={
                            createForm.data.type === 'handover'
                                ? 'Cari item Available berkualitas Baik...'
                                : 'Cari item Used berkualitas Baik...'
                        }
                        value={itemSearch}
                        onChange={(event) => setItemSearch(event.target.value)}
                    />
                    <div className="max-h-56 overflow-y-auto rounded-md border border-slate-200">
                        {loadingOptions ? (
                            <p className="px-3 py-4 text-center text-sm text-slate-400">Memuat item...</p>
                        ) : itemOptions.length === 0 ? (
                            <p className="px-3 py-4 text-center text-sm text-slate-400">Tidak ada item yang dapat dipilih.</p>
                        ) : (
                            itemOptions.map((item) => {
                                const checked = createForm.data.item_ids.includes(item.id);
                                return (
                                    <label
                                        key={item.id}
                                        className={`flex cursor-pointer items-start gap-2 border-b border-slate-100 px-3 py-2 text-sm last:border-b-0 hover:bg-slate-50 ${
                                            checked ? 'bg-blue-50/60' : ''
                                        }`}
                                    >
                                        <input
                                            type="checkbox"
                                            className="mt-0.5 h-4 w-4"
                                            checked={checked}
                                            onChange={() => toggleItem(item)}
                                        />
                                        <span className="min-w-0 flex-1">
                                            <span className="font-mono text-xs text-slate-500">{item.code}</span>
                                            <span className="ml-2 font-medium text-slate-700">{item.name}</span>
                                            <span className="block text-xs text-slate-500">
                                                {item.item_group ?? '-'}
                                                {item.holder_name ? ` · Dipegang: ${item.holder_name}` : ''}
                                            </span>
                                        </span>
                                    </label>
                                );
                            })
                        )}
                    </div>
                    {selectedList.length > 0 && (
                        <div className="mt-2 flex flex-wrap gap-1.5">
                            {selectedList.map((item) => (
                                <span key={item.id} className="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-xs text-blue-700">
                                    {item.code} - {item.name}
                                    <button
                                        type="button"
                                        className="ml-0.5 text-blue-500 hover:text-blue-800"
                                        onClick={() => toggleItem(item)}
                                        aria-label="Hapus pilihan"
                                    >
                                        ×
                                    </button>
                                </span>
                            ))}
                        </div>
                    )}
                </div>
            </FormModal>

            <FormModal
                open={editTarget !== null}
                title={`Edit Mutasi ${editTarget?.transaction_no ?? ''}`}
                onClose={() => setEditTarget(null)}
                onSubmit={submitEdit}
                processing={editForm.processing}
                widthClass="max-w-xl"
            >
                {editTarget && (
                    <p className="rounded-md bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        Mengubah tanggal dan catatan untuk {editTarget.items.length} item pada transaksi ini. Alasan wajib diisi dan perubahan lama tersimpan di audit log.
                    </p>
                )}
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Tanggal Mutasi" required error={editForm.errors.mutation_date}>
                        <input
                            type="date"
                            className={inputClass}
                            value={editForm.data.mutation_date}
                            onChange={(event) => editForm.setData('mutation_date', event.target.value)}
                        />
                    </Field>
                    {editTarget && editTarget.status === 'active' && editTarget.items.length === 1 && (
                        <Field label="Pengguna" error={editForm.errors.employee_id}>
                            <select
                                className={inputClass}
                                value={editForm.data.employee_id}
                                onChange={(event) => editForm.setData('employee_id', event.target.value)}
                            >
                                <option value="">Pilih pengguna</option>
                                {employees.map((employee) => (
                                    <option key={employee.id} value={employee.id}>
                                        {employee.name} ({employee.nik})
                                    </option>
                                ))}
                            </select>
                        </Field>
                    )}
                    <Field label="Catatan" error={editForm.errors.notes} className="sm:col-span-2">
                        <textarea
                            className={`${inputClass} min-h-20`}
                            value={editForm.data.notes}
                            onChange={(event) => editForm.setData('notes', event.target.value)}
                        />
                    </Field>
                    <Field label="Alasan Perubahan" required error={editForm.errors.reason} className="sm:col-span-2">
                        <textarea
                            className={`${inputClass} min-h-20`}
                            value={editForm.data.reason}
                            onChange={(event) => editForm.setData('reason', event.target.value)}
                            placeholder="Contoh: salah input tanggal mutasi"
                        />
                    </Field>
                </div>
            </FormModal>

            <FormModal
                open={cancelTarget !== null}
                title={`Batalkan Mutasi ${cancelTarget?.transaction_no ?? ''}`}
                onClose={() => setCancelTarget(null)}
                onSubmit={submitCancel}
                processing={cancelForm.processing}
                submitLabel="Batalkan Mutasi"
            >
                <p className="text-sm text-slate-600">
                    Pembatalan akan mengembalikan item aktif pada transaksi ini ke pemegang sebelumnya (atau Available jika serah terima baru).
                </p>
                <Field label="Alasan Pembatalan" required error={cancelForm.errors.reason}>
                    <textarea
                        className={`${inputClass} min-h-20`}
                        value={cancelForm.data.reason}
                        onChange={(event) => cancelForm.setData('reason', event.target.value)}
                    />
                </Field>
            </FormModal>

            <FormModal
                open={returnTarget !== null}
                title="Kembalikan Item"
                onClose={() => setReturnTarget(null)}
                onSubmit={submitReturn}
                processing={returnForm.processing}
                submitLabel="Proses Pengembalian"
                widthClass="max-w-2xl"
            >
                {returnTarget && (
                    <>
                        <p className="text-sm text-slate-600">
                            Pilih item yang dikembalikan dari transaksi <span className="font-mono font-semibold">{returnTarget.transaction_no}</span>. Centang
                            kondisi rusak jika item dikembalikan dalam kondisi Rusak.
                        </p>
                        {returnForm.errors.mutation_ids && (
                            <div className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">{returnForm.errors.mutation_ids}</div>
                        )}
                        <div className="overflow-hidden rounded-md border border-slate-200">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-slate-50 text-xs text-slate-500 uppercase">
                                    <tr>
                                        <th className="px-3 py-2">Kembalikan</th>
                                        <th className="px-3 py-2">Item</th>
                                        <th className="px-3 py-2">Kondisi Rusak</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {returnTarget.active_items.map((item) => {
                                        const returned = returnForm.data.mutation_ids.includes(item.id);
                                        const damaged = returnForm.data.damaged_ids.includes(item.id);
                                        return (
                                            <tr key={item.id}>
                                                <td className="px-3 py-2">
                                                    <input
                                                        type="checkbox"
                                                        checked={returned}
                                                        onChange={() => toggleReturnId(item.id)}
                                                        aria-label={`Kembalikan ${item.name ?? ''}`}
                                                    />
                                                </td>
                                                <td className="px-3 py-2">
                                                    <p className="font-medium text-slate-700">{item.name}</p>
                                                    <p className="font-mono text-xs text-slate-500">{item.code}</p>
                                                </td>
                                                <td className="px-3 py-2">
                                                    <label className="inline-flex items-center gap-1.5 text-xs text-red-700">
                                                        <input type="checkbox" checked={damaged} onChange={() => toggleDamagedId(item.id)} />
                                                        Rusak
                                                    </label>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Tanggal Pengembalian" required error={returnForm.errors.mutation_date}>
                                <input
                                    type="date"
                                    className={inputClass}
                                    value={returnForm.data.mutation_date}
                                    onChange={(event) => returnForm.setData('mutation_date', event.target.value)}
                                />
                            </Field>
                            <Field label="Catatan" error={returnForm.errors.notes}>
                                <input
                                    className={inputClass}
                                    value={returnForm.data.notes}
                                    onChange={(event) => returnForm.setData('notes', event.target.value)}
                                />
                            </Field>
                        </div>
                    </>
                )}
            </FormModal>
        </AppLayout>
    );
}
