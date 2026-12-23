import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import { DataTable, type Column } from '@/components/data-table';
import { FilterToolbar, type FilterChip } from '@/components/filter-toolbar';
import { FormModal } from '@/components/modal';
import {
    ActionIconButton,
    Alert,
    Button,
    Field,
    inputClass,
} from '@/components/ui';
import { buildQuery, withQuery } from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    exportMethod as mutationsExport,
    index,
    options as mutationOptionsRoute,
    returnMethod as mutationReturn,
    store,
    updateGroup,
} from '@/routes/mutations';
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
    employees: { id: number; name: string }[];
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
    employees: {
        id: number;
        name: string;
        affiliation: string | null;
    }[];
    items: SelectItemOption[];
};

const inputDate = () => new Date().toISOString().slice(0, 10);

export default function MutationsIndex({
    mutations,
    filters,
    employees,
    typeOptions,
    canManage,
}: Props) {
    const page = usePage<{ auth: { account: AuthAccount | null } }>();
    const canAdd = Boolean(page.props.auth.account?.can?.add_mutation);

    const [createOpen, setCreateOpen] = useState(false);
    const [itemSearch, setItemSearch] = useState('');
    const [itemOptions, setItemOptions] = useState<SelectItemOption[]>([]);
    const [optionsError, setOptionsError] = useState(false);
    const [selectedItems, setSelectedItems] = useState<
        Record<number, SelectItemOption>
    >({});
    const [loadingOptions, setLoadingOptions] = useState(false);
    const [draftFilters, setDraftFilters] = useState({
        employee_id: filters.employee_id ? String(filters.employee_id) : '',
        type: filters.type ?? '',
        status: filters.status ?? '',
        date_start: filters.date_start ?? '',
        date_end: filters.date_end ?? '',
    });

    useEffect(() => {
        setDraftFilters({
            employee_id: filters.employee_id ? String(filters.employee_id) : '',
            type: filters.type ?? '',
            status: filters.status ?? '',
            date_start: filters.date_start ?? '',
            date_end: filters.date_end ?? '',
        });
    }, [
        filters.employee_id,
        filters.type,
        filters.status,
        filters.date_start,
        filters.date_end,
    ]);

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
        setOptionsError(false);
        const timer = window.setTimeout(() => {
            const params = new URLSearchParams({
                type: createForm.data.type,
                search: itemSearch,
            });
            fetch(`${mutationOptionsRoute().url}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error('Gagal memuat item');
                    }

                    return response.json() as Promise<OptionsResponse>;
                })
                .then((data) => {
                    if (!cancelled) {
                        setItemOptions(data.items);
                        setLoadingOptions(false);
                    }
                })
                .catch(() => {
                    if (!cancelled) {
                        setItemOptions([]);
                        setOptionsError(true);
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
            buildQuery({
                ...filters,
                [key]: value === '' || value === null ? undefined : value,
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const formatDateDisplay = (value: string | null): string => {
        if (!value) {
            return '';
        }
        const [year, month, day] = value.split('-');
        return year && month && day ? `${day}/${month}/${year}` : value;
    };

    const parseDateDisplay = (value: string): string => {
        const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value);
        if (!match) {
            return '';
        }
        const [, day, month, year] = match;
        const date = new Date(Number(year), Number(month) - 1, Number(day));
        if (
            date.getFullYear() !== Number(year) ||
            date.getMonth() !== Number(month) - 1 ||
            date.getDate() !== Number(day)
        ) {
            return '';
        }
        return `${year}-${month}-${day}`;
    };

    const applyDraftFilters = () => {
        router.get(
            index().url,
            buildQuery({
                ...filters,
                employee_id: draftFilters.employee_id
                    ? Number(draftFilters.employee_id)
                    : undefined,
                type: draftFilters.type || undefined,
                status: draftFilters.status || undefined,
                date_start: draftFilters.date_start.includes('/')
                    ? parseDateDisplay(draftFilters.date_start) || undefined
                    : draftFilters.date_start || undefined,
                date_end: draftFilters.date_end.includes('/')
                    ? parseDateDisplay(draftFilters.date_end) || undefined
                    : draftFilters.date_end || undefined,
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const exportHref = withQuery(mutationsExport().url, filters);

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
        setOptionsError(false);
        setItemSearch('');
        setCreateOpen(true);
    };

    const toggleItem = (item: SelectItemOption) => {
        const exists = createForm.data.item_ids.includes(item.id);
        const nextIds = exists
            ? createForm.data.item_ids.filter((id) => id !== item.id)
            : [...createForm.data.item_ids, item.id];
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
        const next = exists
            ? returnForm.data.mutation_ids.filter((value) => value !== id)
            : [...returnForm.data.mutation_ids, id];
        returnForm.setData((data) => ({
            ...data,
            mutation_ids: next,
            damaged_ids: exists
                ? data.damaged_ids.filter((value) => value !== id)
                : data.damaged_ids,
        }));
    };

    const toggleDamagedId = (id: number) => {
        const exists = returnForm.data.damaged_ids.includes(id);
        returnForm.setData((data) => ({
            ...data,
            mutation_ids:
                exists || data.mutation_ids.includes(id)
                    ? data.mutation_ids
                    : [...data.mutation_ids, id],
            damaged_ids: exists
                ? data.damaged_ids.filter((value) => value !== id)
                : [...data.damaged_ids, id],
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

    const columns: Column<MutationRow>[] = [
        {
            key: 'employee',
            label: 'Pengguna',
            render: (row) => (
                <span className="font-medium text-ink-900">
                    {row.employee ?? '-'}
                </span>
            ),
        },
        {
            key: 'affiliation',
            label: 'Afiliasi',
            render: (row) => row.affiliation ?? '-',
        },
        {
            key: 'item_groups',
            label: 'Item Group',
            render: (row) => (
                <ul className="space-y-0.5 text-ink-700">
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
                <ul className="space-y-0.5 text-xs text-ink-700">
                    {row.items.map((item) => (
                        <li
                            key={item.id}
                            className={
                                item.is_cancelled
                                    ? 'text-ink-500 line-through'
                                    : ''
                            }
                        >
                            {item.name}{' '}
                            <span className="font-mono text-[11px] text-ink-600">
                                ({item.code})
                            </span>
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            key: 'mutation_date',
            label: 'Tanggal Mutasi',
            sortable: true,
            render: (row) => (
                <span className="whitespace-nowrap">
                    {row.mutation_date_formatted}
                </span>
            ),
        },
        {
            key: 'actions',
            label: 'Actions',
            render: (row) => {
                if (!canManage || row.status === 'cancelled') {
                    return <span className="text-ink-500">-</span>;
                }

                return (
                    <div className="flex flex-wrap items-center gap-1.5">
                        {row.active_items.length > 0 && (
                            <>
                                <ActionIconButton
                                    icon="return"
                                    label={`Kembalikan mutasi ${row.transaction_no}`}
                                    variant="warning"
                                    onClick={() => openReturn(row)}
                                />
                                <ActionIconButton
                                    icon="cancel"
                                    label={`Batalkan mutasi ${row.transaction_no}`}
                                    variant="secondary"
                                    className="text-clay-700 hover:bg-clay-50"
                                    onClick={() => openCancel(row)}
                                />
                            </>
                        )}
                        <ActionIconButton
                            icon="edit"
                            label={`Edit mutasi ${row.transaction_no}`}
                            variant="primary"
                            onClick={() => openEdit(row)}
                        />
                    </div>
                );
            },
        },
    ];

    const resetToolbarFilters = () => {
        setDraftFilters({
            employee_id: '',
            type: '',
            status: '',
            date_start: '',
            date_end: '',
        });
        router.get(index().url, buildQuery({ per_page: filters.per_page }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const employeeFilterLabel = employees.find(
        (employee) => String(employee.id) === String(filters.employee_id),
    );
    const typeFilterLabel = typeOptions.find(
        (option) => option.value === filters.type,
    );
    const statusFilterLabel =
        filters.status === 'active'
            ? 'Aktif'
            : filters.status === 'returned'
              ? 'Dikembalikan'
              : filters.status === 'cancelled'
                ? 'Dibatalkan'
                : '';

    const activeFilterChips: FilterChip[] = [
        ...(filters.employee_id
            ? [
                  {
                      key: 'employee_id',
                      label: employeeFilterLabel
                          ? `Pengguna: ${employeeFilterLabel.name}`
                          : 'Pengguna',
                      onRemove: () => applyFilter('employee_id', null),
                  },
              ]
            : []),
        ...(filters.type
            ? [
                  {
                      key: 'type',
                      label: `Jenis: ${typeFilterLabel?.label ?? filters.type}`,
                      onRemove: () => applyFilter('type', null),
                  },
              ]
            : []),
        ...(filters.status
            ? [
                  {
                      key: 'status',
                      label: `Status: ${statusFilterLabel || filters.status}`,
                      onRemove: () => applyFilter('status', null),
                  },
              ]
            : []),
        ...(filters.date_start
            ? [
                  {
                      key: 'date_start',
                      label: `Mulai: ${formatDateDisplay(filters.date_start)}`,
                      onRemove: () => applyFilter('date_start', null),
                  },
              ]
            : []),
        ...(filters.date_end
            ? [
                  {
                      key: 'date_end',
                      label: `Sampai: ${formatDateDisplay(filters.date_end)}`,
                      onRemove: () => applyFilter('date_end', null),
                  },
              ]
            : []),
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
                            Mutasi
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
                toolbar={
                    <FilterToolbar
                        search={filters.search ?? ''}
                        searchPlaceholder="Cari..."
                        onSearchChange={(value) => applyFilter('search', value)}
                        activeFilters={activeFilterChips}
                        onReset={resetToolbarFilters}
                        onApply={applyDraftFilters}
                        filterContent={
                            <>
                                <label className="block space-y-1.5">
                                    <span className="text-sm font-medium text-ink-800">
                                        Pengguna
                                    </span>
                                    <select
                                        value={draftFilters.employee_id}
                                        onChange={(event) =>
                                            setDraftFilters((previous) => ({
                                                ...previous,
                                                employee_id: event.target.value,
                                            }))
                                        }
                                        className="h-9 w-full rounded-lg border border-ink-200 bg-white px-3 text-sm text-ink-900 outline-none focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                                    >
                                        <option value="">Semua Pengguna</option>
                                        {employees.map((employee) => (
                                            <option
                                                key={employee.id}
                                                value={String(employee.id)}
                                            >
                                                {employee.name}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="block space-y-1.5">
                                    <span className="text-sm font-medium text-ink-800">
                                        Jenis Mutasi
                                    </span>
                                    <select
                                        value={draftFilters.type}
                                        onChange={(event) =>
                                            setDraftFilters((previous) => ({
                                                ...previous,
                                                type: event.target.value,
                                            }))
                                        }
                                        className="h-9 w-full rounded-lg border border-ink-200 bg-white px-3 text-sm text-ink-900 outline-none focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                                    >
                                        <option value="">Semua Jenis</option>
                                        {typeOptions.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="block space-y-1.5">
                                    <span className="text-sm font-medium text-ink-800">
                                        Status
                                    </span>
                                    <select
                                        value={draftFilters.status}
                                        onChange={(event) =>
                                            setDraftFilters((previous) => ({
                                                ...previous,
                                                status: event.target.value,
                                            }))
                                        }
                                        className="h-9 w-full rounded-lg border border-ink-200 bg-white px-3 text-sm text-ink-900 outline-none focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                                    >
                                        <option value="">Semua Status</option>
                                        <option value="active">Aktif</option>
                                        <option value="returned">
                                            Dikembalikan
                                        </option>
                                        <option value="cancelled">
                                            Dibatalkan
                                        </option>
                                    </select>
                                </label>
                                <div className="space-y-1.5">
                                    <span className="text-sm font-medium text-ink-800">
                                        Rentang tanggal
                                    </span>
                                    <div className="grid grid-cols-2 gap-2">
                                        <label className="block">
                                            <span className="mb-1 block text-xs font-medium text-ink-600">
                                                Mutasi mulai
                                            </span>
                                            <input
                                                type="text"
                                                inputMode="numeric"
                                                maxLength={10}
                                                value={
                                                    draftFilters.date_start.includes(
                                                        '/',
                                                    )
                                                        ? draftFilters.date_start
                                                        : formatDateDisplay(
                                                              draftFilters.date_start,
                                                          )
                                                }
                                                onChange={(event) =>
                                                    setDraftFilters(
                                                        (previous) => ({
                                                            ...previous,
                                                            date_start:
                                                                event.target
                                                                    .value,
                                                        }),
                                                    )
                                                }
                                                placeholder="dd/mm/yyyy"
                                                className="h-9 w-full rounded-lg border border-ink-200 bg-white px-2.5 text-sm text-ink-900 outline-none placeholder:text-ink-500 focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                                            />
                                        </label>
                                        <label className="block">
                                            <span className="mb-1 block text-xs font-medium text-ink-600">
                                                Mutasi sampai
                                            </span>
                                            <input
                                                type="text"
                                                inputMode="numeric"
                                                maxLength={10}
                                                value={
                                                    draftFilters.date_end.includes(
                                                        '/',
                                                    )
                                                        ? draftFilters.date_end
                                                        : formatDateDisplay(
                                                              draftFilters.date_end,
                                                          )
                                                }
                                                onChange={(event) =>
                                                    setDraftFilters(
                                                        (previous) => ({
                                                            ...previous,
                                                            date_end:
                                                                event.target
                                                                    .value,
                                                        }),
                                                    )
                                                }
                                                placeholder="dd/mm/yyyy"
                                                className="h-9 w-full rounded-lg border border-ink-200 bg-white px-2.5 text-sm text-ink-900 outline-none placeholder:text-ink-500 focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                                            />
                                        </label>
                                    </div>
                                </div>
                            </>
                        }
                    />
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
                    <Field
                        label="Jenis Mutasi"
                        required
                        error={createForm.errors.type}
                    >
                        <select
                            className={inputClass}
                            value={createForm.data.type}
                            onChange={(event) => {
                                const value = event.target.value as
                                    | 'handover'
                                    | 'transfer';
                                createForm.setData((data) => ({
                                    ...data,
                                    type: value,
                                    item_ids: [],
                                }));
                                setSelectedItems({});
                                setItemOptions([]);
                            }}
                        >
                            <option value="handover">
                                Serah Terima (Available ke Used)
                            </option>
                            <option value="transfer">
                                Pindah Pengguna (Used ke Used)
                            </option>
                        </select>
                    </Field>
                    <Field
                        label="Tanggal Mutasi"
                        required
                        error={createForm.errors.mutation_date}
                    >
                        <input
                            type="date"
                            className={inputClass}
                            value={createForm.data.mutation_date}
                            onChange={(event) =>
                                createForm.setData(
                                    'mutation_date',
                                    event.target.value,
                                )
                            }
                        />
                    </Field>
                    <Field
                        label="Pengguna Tujuan"
                        required
                        error={createForm.errors.employee_id}
                        className="sm:col-span-2"
                    >
                        <select
                            className={inputClass}
                            value={createForm.data.employee_id}
                            onChange={(event) =>
                                createForm.setData(
                                    'employee_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Pilih pengguna</option>
                            {employees.map((employee) => (
                                <option key={employee.id} value={employee.id}>
                                    {employee.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        label="Catatan"
                        error={createForm.errors.notes}
                        className="sm:col-span-2"
                    >
                        <textarea
                            className={`${inputClass} min-h-20`}
                            value={createForm.data.notes}
                            onChange={(event) =>
                                createForm.setData('notes', event.target.value)
                            }
                            placeholder="Catatan opsional"
                        />
                    </Field>
                </div>

                <fieldset>
                    <legend className="mb-2 flex w-full items-center justify-between gap-3">
                        <span className="text-sm font-medium text-ink-800">
                            Pilih Item <span className="text-ember-700">*</span>
                        </span>
                        <span className="numeric text-xs text-ink-600">
                            {createForm.data.item_ids.length} item dipilih
                        </span>
                    </legend>
                    {createForm.errors.item_ids && (
                        <div
                            className="mb-2 rounded-md border border-clay-200 bg-clay-50 px-3 py-2 text-xs text-clay-800"
                            role="alert"
                        >
                            {createForm.errors.item_ids}
                        </div>
                    )}
                    <input
                        type="search"
                        aria-label="Cari item yang akan dimutasi"
                        className={`${inputClass} mb-2`}
                        placeholder={
                            createForm.data.type === 'handover'
                                ? 'Cari item Available berkualitas Baik...'
                                : 'Cari item Used berkualitas Baik...'
                        }
                        value={itemSearch}
                        onChange={(event) => setItemSearch(event.target.value)}
                    />
                    <div className="max-h-56 overflow-y-auto rounded-md border border-ink-200">
                        {loadingOptions ? (
                            <p
                                className="px-3 py-4 text-center text-sm text-ink-600"
                                role="status"
                            >
                                Memuat item...
                            </p>
                        ) : optionsError ? (
                            <p
                                className="px-3 py-4 text-center text-sm text-clay-700"
                                role="alert"
                            >
                                Daftar item gagal dimuat. Ubah pencarian untuk
                                mencoba lagi.
                            </p>
                        ) : itemOptions.length === 0 ? (
                            <p className="px-3 py-4 text-center text-sm text-ink-600">
                                Tidak ada item yang dapat dipilih.
                            </p>
                        ) : (
                            itemOptions.map((item) => {
                                const checked =
                                    createForm.data.item_ids.includes(item.id);
                                return (
                                    <label
                                        key={item.id}
                                        className={cn(
                                            'flex items-start gap-2 border-b border-ink-100 px-3 py-2.5 text-sm last:border-b-0 hover:bg-paper-50',
                                            checked && 'bg-ember-50/60',
                                        )}
                                    >
                                        <input
                                            type="checkbox"
                                            className="mt-1 h-4 w-4"
                                            checked={checked}
                                            onChange={() => toggleItem(item)}
                                        />
                                        <span className="min-w-0 flex-1">
                                            <span className="font-mono text-[11px] text-ink-600">
                                                {item.code}
                                            </span>
                                            <span className="ml-2 font-medium text-ink-800">
                                                {item.name}
                                            </span>
                                            <span className="block text-xs text-ink-600">
                                                {item.item_group ?? '-'}
                                                {item.holder_name
                                                    ? ` - Dipegang: ${item.holder_name}`
                                                    : ''}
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
                                <span
                                    key={item.id}
                                    className="inline-flex min-h-8 items-center gap-1 rounded-sm border border-ink-200 bg-paper-50 py-0.5 pr-1 pl-2 text-xs text-ink-700"
                                >
                                    {item.code} - {item.name}
                                    <button
                                        type="button"
                                        className="inline-flex h-7 w-7 items-center justify-center rounded-sm text-ink-500 hover:bg-ink-100 hover:text-ink-950"
                                        onClick={() => toggleItem(item)}
                                        aria-label={`Hapus ${item.code} dari pilihan`}
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="1.8"
                                            strokeLinecap="round"
                                            className="h-3.5 w-3.5"
                                            aria-hidden="true"
                                        >
                                            <path d="M6 6l12 12M18 6 6 18" />
                                        </svg>
                                    </button>
                                </span>
                            ))}
                        </div>
                    )}
                </fieldset>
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
                    <Alert tone="neutral">
                        Mengubah tanggal dan catatan untuk{' '}
                        {editTarget.items.length} item pada transaksi ini.
                        Alasan wajib diisi dan perubahan lama tersimpan di audit
                        log.
                    </Alert>
                )}
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Tanggal Mutasi"
                        required
                        error={editForm.errors.mutation_date}
                    >
                        <input
                            type="date"
                            className={inputClass}
                            value={editForm.data.mutation_date}
                            onChange={(event) =>
                                editForm.setData(
                                    'mutation_date',
                                    event.target.value,
                                )
                            }
                        />
                    </Field>
                    {editTarget &&
                        editTarget.status === 'active' &&
                        editTarget.items.length === 1 && (
                            <Field
                                label="Pengguna"
                                error={editForm.errors.employee_id}
                            >
                                <select
                                    className={inputClass}
                                    value={editForm.data.employee_id}
                                    onChange={(event) =>
                                        editForm.setData(
                                            'employee_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih pengguna</option>
                                    {employees.map((employee) => (
                                        <option
                                            key={employee.id}
                                            value={employee.id}
                                        >
                                            {employee.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        )}
                    <Field
                        label="Catatan"
                        error={editForm.errors.notes}
                        className="sm:col-span-2"
                    >
                        <textarea
                            className={`${inputClass} min-h-20`}
                            value={editForm.data.notes}
                            onChange={(event) =>
                                editForm.setData('notes', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Alasan Perubahan"
                        required
                        error={editForm.errors.reason}
                        className="sm:col-span-2"
                    >
                        <textarea
                            className={`${inputClass} min-h-20`}
                            value={editForm.data.reason}
                            onChange={(event) =>
                                editForm.setData('reason', event.target.value)
                            }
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
                <p className="text-sm leading-relaxed text-ink-700">
                    Pembatalan akan mengembalikan item aktif pada transaksi ini
                    ke pemegang sebelumnya, atau Available jika serah terima
                    baru.
                </p>
                <Field
                    label="Alasan Pembatalan"
                    required
                    error={cancelForm.errors.reason}
                >
                    <textarea
                        className={`${inputClass} min-h-20`}
                        value={cancelForm.data.reason}
                        onChange={(event) =>
                            cancelForm.setData('reason', event.target.value)
                        }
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
                        <p className="text-sm leading-relaxed text-ink-700">
                            Pilih item yang dikembalikan dari transaksi{' '}
                            <span className="code-tag">
                                {returnTarget.transaction_no}
                            </span>
                            . Centang kondisi rusak jika item dikembalikan dalam
                            kondisi Rusak.
                        </p>
                        {returnForm.errors.mutation_ids && (
                            <div
                                className="rounded-md border border-clay-200 bg-clay-50 px-3 py-2 text-xs text-clay-800"
                                role="alert"
                            >
                                {returnForm.errors.mutation_ids}
                            </div>
                        )}
                        <div
                            role="region"
                            aria-label="Daftar item yang dikembalikan"
                            tabIndex={0}
                            className="overflow-x-auto rounded-md border border-ink-200 focus-visible:outline-offset-[-2px]"
                        >
                            <table className="w-full min-w-[480px] text-left text-sm">
                                <thead className="bg-paper-50 text-xs text-ink-700">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="border-b border-ink-200 px-3 py-2 font-semibold"
                                        >
                                            Kembalikan
                                        </th>
                                        <th
                                            scope="col"
                                            className="border-b border-ink-200 px-3 py-2 font-semibold"
                                        >
                                            Item
                                        </th>
                                        <th
                                            scope="col"
                                            className="border-b border-ink-200 px-3 py-2 font-semibold"
                                        >
                                            Kondisi Rusak
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-ink-100">
                                    {returnTarget.active_items.map((item) => {
                                        const returned =
                                            returnForm.data.mutation_ids.includes(
                                                item.id,
                                            );
                                        const damaged =
                                            returnForm.data.damaged_ids.includes(
                                                item.id,
                                            );
                                        return (
                                            <tr key={item.id}>
                                                <td className="px-3 py-2.5">
                                                    <input
                                                        type="checkbox"
                                                        className="h-4 w-4"
                                                        checked={returned}
                                                        onChange={() =>
                                                            toggleReturnId(
                                                                item.id,
                                                            )
                                                        }
                                                        aria-label={`Kembalikan ${item.name ?? ''}`}
                                                    />
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    <p className="font-medium text-ink-800">
                                                        {item.name}
                                                    </p>
                                                    <p className="font-mono text-[11px] text-ink-600">
                                                        {item.code}
                                                    </p>
                                                </td>
                                                <td className="px-3 py-2.5">
                                                    <label className="inline-flex min-h-11 items-center gap-1.5 text-xs text-clay-700">
                                                        <input
                                                            type="checkbox"
                                                            className="h-4 w-4"
                                                            checked={damaged}
                                                            onChange={() =>
                                                                toggleDamagedId(
                                                                    item.id,
                                                                )
                                                            }
                                                        />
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
                            <Field
                                label="Tanggal Pengembalian"
                                required
                                error={returnForm.errors.mutation_date}
                            >
                                <input
                                    type="date"
                                    className={inputClass}
                                    value={returnForm.data.mutation_date}
                                    onChange={(event) =>
                                        returnForm.setData(
                                            'mutation_date',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Catatan"
                                error={returnForm.errors.notes}
                            >
                                <input
                                    className={inputClass}
                                    value={returnForm.data.notes}
                                    onChange={(event) =>
                                        returnForm.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                    </>
                )}
            </FormModal>
        </AppLayout>
    );
}
