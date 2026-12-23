import { router } from '@inertiajs/react';
import {
    Children,
    createContext,
    isValidElement,
    useEffect,
    useContext,
    useState,
    type FormEvent,
    type ReactElement,
    type ReactNode,
} from 'react';
import { buildQuery } from '@/lib/format';
import { inputClass } from '@/components/ui';
import { FilterToolbar, type FilterChip } from '@/components/filter-toolbar';
import { cn } from '@/lib/utils';
import type { Paginated, QueryFilters } from '@/types';

export type Column<T> = {
    key: string;
    label: string;
    sortable?: boolean;
    className?: string;
    render?: (row: T, rowNumber: number) => ReactNode;
};

const IGNORED_FILTER_KEYS = new Set(['sort', 'direction', 'per_page', 'page']);
const FILTER_LABELS: Record<string, string> = {
    affiliation_id: 'Afiliasi',
    category_id: 'Kategori',
    date_end: 'Tanggal sampai',
    date_start: 'Tanggal mulai',
    department_id: 'Departemen',
    employee_id: 'Pengguna',
    location_id: 'Lokasi',
    quarter: 'Triwulan',
    role: 'Peran',
    status: 'Status',
    technician_id: 'Teknisi',
    type: 'Jenis',
    year: 'Tahun',
    start: 'Tanggal mulai',
    end: 'Tanggal akhir',
    item_group_id: 'Item Group',
    purchase_start: 'Pembelian mulai',
    purchase_end: 'Pembelian sampai',
};
const FILTER_QUERY_KEYS: Record<string, string> = {
    'Filter afiliasi': 'affiliation_id',
    'Filter departemen': 'department_id',
    'Filter item group': 'item_group_id',
    'Filter kategori': 'category_id',
    'Filter kualitas': 'quality',
    'Filter lokasi': 'location_id',
    'Filter merk': 'brand_id',
    'Filter peran': 'role',
    'Filter pengguna': 'employee_id',
    'Filter status': 'status',
    'Filter teknisi': 'technician_id',
    'Filter triwulan': 'quarter',
    'Filter tahun': 'year',
};

type FilterDraftContextValue = {
    filters: QueryFilters;
    setFilter: (key: string, value: string | undefined) => void;
};

const FilterDraftContext = createContext<FilterDraftContextValue | null>(null);

function getFilterOptionLabels(children: ReactNode): Map<string, string> {
    const labels = new Map<string, string>();

    Children.forEach(children, (child) => {
        if (!isValidElement(child)) {
            return;
        }

        const element = child as ReactElement<{
            ariaLabel?: string;
            children?: ReactNode;
            options?: { value: string; label: string }[];
        }>;

        if (element.type === FilterSelect) {
            const filterKey = FILTER_QUERY_KEYS[element.props.ariaLabel ?? ''];
            for (const option of element.props.options ?? []) {
                if (filterKey) {
                    labels.set(`${filterKey}:${option.value}`, option.label);
                }
            }
        }

        if (element.props.children) {
            for (const [value, label] of getFilterOptionLabels(
                element.props.children,
            )) {
                labels.set(value, label);
            }
        }
    });

    return labels;
}

function formatFilterDate(value: string): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    return match ? `${match[3]}/${match[2]}/${match[1]}` : value;
}

export function DataTable<T>({
    columns,
    paginator,
    filters,
    url,
    extraFilters,
    emptyMessage = 'Belum ada data.',
    toolbar,
}: {
    columns: Column<T>[];
    paginator: Paginated<T>;
    filters: QueryFilters;
    url: string;
    extraFilters?: ReactNode;
    searchPlaceholder?: string;
    emptyMessage?: string;
    toolbar?: ReactNode;
}): ReactNode {
    const [pending, setPending] = useState(false);
    const [draftFilters, setDraftFilters] = useState<QueryFilters>(filters);
    const sort = String(filters.sort ?? '');
    const direction = String(filters.direction ?? 'asc');
    const perPage = String(filters.per_page ?? '10');
    const filterStateKey = JSON.stringify(filters);

    useEffect(() => {
        setDraftFilters(filters);
    }, [filterStateKey]);

    const updateQuery = (overrides: QueryFilters, resetPage = true): void => {
        const merged: QueryFilters = { ...filters, ...overrides };
        if (resetPage && !('page' in overrides)) {
            merged.page = undefined;
        }
        setPending(true);
        router.get(url, buildQuery(merged), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => setPending(false),
        });
    };

    const hasActiveFilters = Object.entries(filters).some(
        ([key, value]) =>
            !IGNORED_FILTER_KEYS.has(key) &&
            value !== null &&
            value !== undefined &&
            String(value) !== '',
    );

    const resetFilters = (): void => {
        setPending(true);
        router.get(url, buildQuery({ per_page: perPage }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => setPending(false),
        });
    };

    const optionLabels = getFilterOptionLabels(extraFilters);
    const activeFilters: FilterChip[] = Object.entries(filters)
        .filter(
            ([key, value]) =>
                key !== 'search' &&
                !IGNORED_FILTER_KEYS.has(key) &&
                value !== null &&
                value !== undefined &&
                String(value) !== '',
        )
        .map(([key, value]) => {
            const filterValue = String(value);
            const filterLabel = FILTER_LABELS[key] ?? key.replaceAll('_', ' ');
            const displayValue = key.startsWith('date_')
                ? formatFilterDate(filterValue)
                : (optionLabels.get(`${key}:${filterValue}`) ?? filterValue);
            const datePairs = [
                ['date_start', 'date_end'],
                ['start', 'end'],
                ['purchase_start', 'purchase_end'],
            ];
            const datePair = datePairs.find((pair) => pair.includes(key));

            if (datePair) {
                const [startKey, endKey] = datePair;
                const dateStart = String(filters[startKey] ?? '');
                const dateEnd = String(filters[endKey] ?? '');
                return {
                    key: 'date_range',
                    label: `Tanggal: ${dateStart ? formatFilterDate(dateStart) : 'awal'} - ${dateEnd ? formatFilterDate(dateEnd) : 'akhir'}`,
                    onRemove: () =>
                        updateQuery({
                            [startKey]: undefined,
                            [endKey]: undefined,
                        }),
                };
            }

            return {
                key,
                label: `${filterLabel}: ${displayValue}`,
                onRemove: () => updateQuery({ [key]: undefined }),
            };
        })
        .filter(
            (filter, index, list) =>
                list.findIndex((entry) => entry.key === filter.key) === index,
        );

    const pages: number[] = [];
    const maxVisible = 5;
    let start = Math.max(
        1,
        paginator.current_page - Math.floor(maxVisible / 2),
    );
    const end = Math.min(paginator.last_page, start + maxVisible - 1);
    start = Math.max(1, end - maxVisible + 1);
    for (let page = start; page <= end; page++) {
        pages.push(page);
    }

    const rowOffset = (paginator.current_page - 1) * paginator.per_page;

    return (
        <section className="overflow-hidden rounded-lg border border-ink-200 bg-white">
            <div className="border-b border-ink-200 p-3">
                {toolbar ?? (
                    <FilterToolbar
                        search={String(filters.search ?? '')}
                        searchPlaceholder="Cari..."
                        onSearchChange={(value) =>
                            updateQuery({ search: value || undefined })
                        }
                        activeFilters={activeFilters}
                        onReset={resetFilters}
                        onApply={() => {
                            const overrides = { ...draftFilters };
                            delete overrides.page;
                            updateQuery(overrides);
                        }}
                        filterContent={
                            <FilterDraftContext.Provider
                                value={{
                                    filters: draftFilters,
                                    setFilter: (key, value) =>
                                        setDraftFilters((previous) => ({
                                            ...previous,
                                            [key]: value,
                                        })),
                                }}
                            >
                                {extraFilters}
                            </FilterDraftContext.Provider>
                        }
                    />
                )}
            </div>
            <div
                role="region"
                aria-label="Tabel data"
                tabIndex={0}
                className="overflow-x-auto focus-visible:outline-offset-[-2px]"
            >
                <table
                    className="w-full min-w-[720px] text-left text-sm"
                    aria-busy={pending || undefined}
                >
                    <caption className="sr-only">Daftar data</caption>
                    <thead className="bg-paper-50 text-xs text-ink-700">
                        <tr>
                            <th
                                scope="col"
                                className="w-14 border-b border-ink-200 px-3 py-2.5 text-center font-semibold"
                            >
                                No
                            </th>
                            {columns.map((column) => {
                                const isSorted = sort === column.key;
                                const ariaSort = column.sortable
                                    ? isSorted
                                        ? direction === 'asc'
                                            ? 'ascending'
                                            : 'descending'
                                        : 'none'
                                    : undefined;

                                return (
                                    <th
                                        key={column.key}
                                        scope="col"
                                        aria-sort={ariaSort}
                                        className={cn(
                                            'border-b border-ink-200 px-3 py-2.5 font-semibold',
                                            column.className,
                                        )}
                                    >
                                        {column.sortable ? (
                                            <button
                                                type="button"
                                                className="inline-flex min-h-11 w-full items-center gap-1.5 text-left font-semibold text-ink-700 transition-colors hover:text-ember-700"
                                                onClick={() =>
                                                    updateQuery({
                                                        sort: column.key,
                                                        direction:
                                                            isSorted &&
                                                            direction === 'asc'
                                                                ? 'desc'
                                                                : 'asc',
                                                    })
                                                }
                                            >
                                                {column.label}
                                                <span
                                                    aria-hidden="true"
                                                    className={cn(
                                                        'text-[11px]',
                                                        isSorted
                                                            ? 'text-ember-700'
                                                            : 'text-ink-400',
                                                    )}
                                                >
                                                    {isSorted
                                                        ? direction === 'asc'
                                                            ? '↑'
                                                            : '↓'
                                                        : '↕'}
                                                </span>
                                            </button>
                                        ) : (
                                            column.label
                                        )}
                                    </th>
                                );
                            })}
                        </tr>
                    </thead>
                    <tbody
                        className={cn(
                            'divide-y divide-ink-100 transition-opacity',
                            pending && 'opacity-60',
                        )}
                    >
                        {paginator.data.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={columns.length + 1}
                                    className="px-4 py-10 text-center"
                                >
                                    <div className="mx-auto flex max-w-sm flex-col items-center gap-1">
                                        <p className="font-semibold text-ink-800">
                                            {emptyMessage}
                                        </p>
                                        <p className="text-sm text-ink-600">
                                            {hasActiveFilters
                                                ? 'Coba hapus filter atau ubah kata kunci pencarian.'
                                                : 'Data akan muncul di sini setelah ditambahkan.'}
                                        </p>
                                        {hasActiveFilters && (
                                            <button
                                                type="button"
                                                onClick={resetFilters}
                                                disabled={pending}
                                                className="mt-2 inline-flex min-h-11 items-center rounded-md border border-ink-300 bg-white px-3 text-xs font-semibold text-ink-800 transition-colors hover:bg-paper-50 disabled:bg-ink-100 disabled:text-ink-500"
                                            >
                                                Hapus filter
                                            </button>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        ) : (
                            paginator.data.map((row, index) => {
                                const rowNumber = rowOffset + index + 1;
                                const record = row as Record<string, unknown>;
                                return (
                                    <tr
                                        key={String(record.id ?? rowNumber)}
                                        className="align-top even:bg-paper-50/50 hover:bg-paper-50"
                                    >
                                        <td className="numeric px-3 py-3 text-center text-ink-600">
                                            {rowNumber}
                                        </td>
                                        {columns.map((column) => {
                                            let content: ReactNode;
                                            if (column.render) {
                                                content = column.render(
                                                    row,
                                                    rowNumber,
                                                );
                                            } else {
                                                const value =
                                                    record[column.key];
                                                if (
                                                    value === null ||
                                                    value === undefined ||
                                                    value === ''
                                                ) {
                                                    content = (
                                                        <span className="text-ink-500">
                                                            -
                                                        </span>
                                                    );
                                                } else if (
                                                    typeof value === 'boolean'
                                                ) {
                                                    content = value
                                                        ? 'Ya'
                                                        : 'Tidak';
                                                } else if (
                                                    typeof value === 'number'
                                                ) {
                                                    content =
                                                        value.toLocaleString(
                                                            'id-ID',
                                                        );
                                                } else if (
                                                    typeof value === 'string' ||
                                                    typeof value === 'number'
                                                ) {
                                                    content = value;
                                                } else {
                                                    content =
                                                        JSON.stringify(value);
                                                }
                                            }
                                            return (
                                                <td
                                                    key={column.key}
                                                    className={cn(
                                                        'px-3 py-3 text-ink-700',
                                                        column.className,
                                                    )}
                                                >
                                                    {content}
                                                </td>
                                            );
                                        })}
                                    </tr>
                                );
                            })
                        )}
                    </tbody>
                </table>
            </div>

            <div className="flex flex-col gap-3 border-t border-ink-200 bg-paper-50 px-4 py-3 text-sm text-ink-700 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex flex-wrap items-center justify-between gap-3 sm:justify-start">
                    <p aria-live="polite">
                        {pending ? (
                            'Memuat data...'
                        ) : (
                            <>
                                Menampilkan{' '}
                                <span className="numeric font-semibold text-ink-950">
                                    {paginator.from ?? 0}-{paginator.to ?? 0}
                                </span>{' '}
                                dari{' '}
                                <span className="numeric font-semibold text-ink-950">
                                    {paginator.total}
                                </span>{' '}
                                data
                            </>
                        )}
                    </p>
                    <label className="flex h-9 items-center gap-2 text-xs font-medium text-ink-600">
                        <span>Show</span>
                        <select
                            aria-label="Baris per halaman"
                            value={perPage}
                            onChange={(event) =>
                                updateQuery({ per_page: event.target.value })
                            }
                            className="h-9 rounded-lg border border-ink-200 bg-white px-2 text-sm text-ink-800 outline-none focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                        >
                            {[10, 25, 50, 100].map((value) => (
                                <option key={value} value={String(value)}>
                                    {value} baris
                                </option>
                            ))}
                        </select>
                    </label>
                </div>
                <div className="flex w-full items-center justify-between gap-2 sm:w-auto">
                    <button
                        type="button"
                        disabled={paginator.current_page <= 1 || pending}
                        onClick={() =>
                            updateQuery(
                                { page: String(paginator.current_page - 1) },
                                false,
                            )
                        }
                        className="inline-flex min-h-11 items-center justify-center rounded-md border border-ink-300 bg-white px-3 text-sm font-medium text-ink-800 transition-colors hover:bg-paper-50 disabled:border-ink-200 disabled:bg-ink-100 disabled:text-ink-500"
                    >
                        Sebelumnya
                    </button>
                    <div className="hidden items-center gap-1 sm:flex">
                        {pages.map((page) => (
                            <button
                                key={page}
                                type="button"
                                aria-current={
                                    page === paginator.current_page
                                        ? 'page'
                                        : undefined
                                }
                                onClick={() =>
                                    updateQuery({ page: String(page) }, false)
                                }
                                className={cn(
                                    'numeric inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border px-3 text-sm font-medium transition-colors',
                                    page === paginator.current_page
                                        ? 'border-ink-950 bg-ink-950 text-white'
                                        : 'border-ink-300 bg-white text-ink-800 hover:bg-paper-50',
                                )}
                            >
                                {page}
                            </button>
                        ))}
                    </div>
                    <button
                        type="button"
                        disabled={
                            paginator.current_page >= paginator.last_page ||
                            pending
                        }
                        onClick={() =>
                            updateQuery(
                                { page: String(paginator.current_page + 1) },
                                false,
                            )
                        }
                        className="inline-flex min-h-11 items-center justify-center rounded-md border border-ink-300 bg-white px-3 text-sm font-medium text-ink-800 transition-colors hover:bg-paper-50 disabled:border-ink-200 disabled:bg-ink-100 disabled:text-ink-500"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </section>
    );
}

export function FilterSelect({
    value,
    onChange,
    options,
    placeholder,
    ariaLabel,
    label,
}: {
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    placeholder: string;
    ariaLabel: string;
    label?: string;
}): ReactNode {
    const filterDraft = useContext(FilterDraftContext);
    const filterKey = FILTER_QUERY_KEYS[ariaLabel];
    const selectedValue =
        filterDraft && filterKey
            ? String(filterDraft.filters[filterKey] ?? '')
            : value;
    const visibleLabel =
        label ??
        ariaLabel
            .replace(/^Filter\s+/i, '')
            .replace(/^./, (character) => character.toUpperCase());

    return (
        <label className="flex w-full flex-col gap-1.5">
            <span className="text-sm font-medium text-ink-800">
                {visibleLabel}
            </span>
            <select
                value={selectedValue}
                onChange={(event) => {
                    if (filterDraft && filterKey) {
                        filterDraft.setFilter(
                            filterKey,
                            event.target.value || undefined,
                        );
                    } else {
                        onChange(event.target.value);
                    }
                }}
                className={cn(
                    inputClass,
                    'h-9 min-h-9 rounded-lg border-ink-200 px-3 text-sm sm:w-full',
                )}
            >
                <option value="">{placeholder}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </label>
    );
}

export function DateRangeFilter({
    startLabel = 'Tanggal mulai',
    endLabel = 'Tanggal akhir',
    startFilterKey = 'date_start',
    endFilterKey = 'date_end',
    startValue,
    endValue,
    onStartChange,
    onEndChange,
    onSubmit,
}: {
    startLabel?: string;
    endLabel?: string;
    startFilterKey?: string;
    endFilterKey?: string;
    startValue: string;
    endValue: string;
    onStartChange: (value: string) => void;
    onEndChange: (value: string) => void;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
}): ReactNode {
    const filterDraft = useContext(FilterDraftContext);
    const formatDate = (value: string): string => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        return match ? `${match[3]}/${match[2]}/${match[1]}` : '';
    };
    const parseDate = (value: string): string => {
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
    const currentStart = filterDraft
        ? String(filterDraft.filters[startFilterKey] ?? '')
        : startValue;
    const currentEnd = filterDraft
        ? String(filterDraft.filters[endFilterKey] ?? '')
        : endValue;
    const [startDraft, setStartDraft] = useState(formatDate(currentStart));
    const [endDraft, setEndDraft] = useState(formatDate(currentEnd));

    useEffect(() => {
        setStartDraft(formatDate(currentStart));
        setEndDraft(formatDate(currentEnd));
    }, [currentStart, currentEnd]);

    return (
        <form
            data-filter-date-range
            onSubmit={onSubmit}
            className="grid w-full grid-cols-2 gap-2"
        >
            <label className="flex min-w-0 flex-col gap-1.5">
                <span className="text-sm font-medium text-ink-800">
                    {startLabel}
                </span>
                <input
                    type="text"
                    inputMode="numeric"
                    maxLength={10}
                    value={startDraft}
                    placeholder="dd/mm/yyyy"
                    onChange={(event) => {
                        setStartDraft(event.target.value);
                        const value = parseDate(event.target.value);
                        onStartChange(value);
                        filterDraft?.setFilter(
                            startFilterKey,
                            value || undefined,
                        );
                    }}
                    className={cn(
                        inputClass,
                        'h-9 min-h-9 rounded-lg border-ink-200 px-3 text-sm',
                    )}
                />
            </label>
            <label className="flex min-w-0 flex-col gap-1.5">
                <span className="text-sm font-medium text-ink-800">
                    {endLabel}
                </span>
                <input
                    type="text"
                    inputMode="numeric"
                    maxLength={10}
                    value={endDraft}
                    placeholder="dd/mm/yyyy"
                    onChange={(event) => {
                        setEndDraft(event.target.value);
                        const value = parseDate(event.target.value);
                        onEndChange(value);
                        filterDraft?.setFilter(
                            endFilterKey,
                            value || undefined,
                        );
                    }}
                    className={cn(
                        inputClass,
                        'h-9 min-h-9 rounded-lg border-ink-200 px-3 text-sm',
                    )}
                />
            </label>
        </form>
    );
}
