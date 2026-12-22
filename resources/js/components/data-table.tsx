import { router } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { buildQuery } from '@/lib/format';
import { inputClass } from '@/components/ui';
import type { Paginated, QueryFilters } from '@/types';

export type Column<T> = {
    key: string;
    label: string;
    sortable?: boolean;
    className?: string;
    render?: (row: T, rowNumber: number) => ReactNode;
};

export function DataTable<T>({
    columns,
    paginator,
    filters,
    url,
    extraFilters,
    searchPlaceholder = 'Cari data...',
    emptyMessage = 'Belum ada data.',
}: {
    columns: Column<T>[];
    paginator: Paginated<T>;
    filters: QueryFilters;
    url: string;
    extraFilters?: ReactNode;
    searchPlaceholder?: string;
    emptyMessage?: string;
}): ReactNode {
    const [search, setSearch] = useState(String(filters.search ?? ''));
    const currentSearch = String(filters.search ?? '');
    const sort = String(filters.sort ?? '');
    const direction = String(filters.direction ?? 'asc');
    const perPage = String(filters.per_page ?? '10');
    const initialized = useRef(false);

    useEffect(() => {
        setSearch(currentSearch);
        initialized.current = false;
    }, [currentSearch]);

    const updateQuery = (overrides: QueryFilters, resetPage = true): void => {
        const merged: QueryFilters = { ...filters, ...overrides };
        if (resetPage && !('page' in overrides)) {
            merged.page = undefined;
        }
        router.get(url, buildQuery(merged), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (!initialized.current) {
            initialized.current = true;

            return;
        }
        const timer = window.setTimeout(() => {
            if (search !== currentSearch) {
                updateQuery({ search: search || undefined });
            }
        }, 400);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const pages: number[] = [];
    const maxVisible = 5;
    let start = Math.max(1, paginator.current_page - Math.floor(maxVisible / 2));
    const end = Math.min(paginator.last_page, start + maxVisible - 1);
    start = Math.max(1, end - maxVisible + 1);
    for (let page = start; page <= end; page++) {
        pages.push(page);
    }

    const rowOffset = (paginator.current_page - 1) * paginator.per_page;

    return (
        <div className="space-y-3">
            <div className="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex flex-1 flex-wrap items-center gap-2">
                        <span className="text-sm font-semibold text-slate-600">Filter</span>
                        <input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={searchPlaceholder}
                            className={`${inputClass} w-full sm:w-64`}
                            aria-label="Filter pencarian"
                        />
                        {extraFilters}
                    </div>
                    <div className="flex items-center gap-2 text-sm text-slate-600">
                        <label htmlFor={`show-${url}`} className="whitespace-nowrap">
                            Show
                        </label>
                        <select
                            id={`show-${url}`}
                            value={perPage}
                            onChange={(event) => updateQuery({ per_page: event.target.value })}
                            className={`${inputClass} w-20 py-1.5`}
                        >
                            {[10, 25, 50, 100].map((value) => (
                                <option key={value} value={String(value)}>
                                    {value}
                                </option>
                            ))}
                        </select>
                        <span className="whitespace-nowrap text-xs text-slate-400">baris</span>
                    </div>
                </div>
            </div>

            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[720px] text-left text-sm">
                        <thead className="bg-slate-50 text-xs tracking-wide text-slate-600 uppercase">
                            <tr>
                                <th className="w-14 border-b border-slate-200 px-3 py-3 text-center font-semibold">No</th>
                                {columns.map((column) => {
                                    const isSorted = sort === column.key;
                                    return (
                                        <th key={column.key} className={`border-b border-slate-200 px-3 py-3 font-semibold ${column.className ?? ''}`}>
                                            {column.sortable ? (
                                                <button
                                                    type="button"
                                                    className="inline-flex items-center gap-1 hover:text-blue-600"
                                                    onClick={() =>
                                                        updateQuery({
                                                            sort: column.key,
                                                            direction: isSorted && direction === 'asc' ? 'desc' : 'asc',
                                                        })
                                                    }
                                                >
                                                    {column.label}
                                                    <span className={isSorted ? 'text-blue-600' : 'text-slate-300'}>
                                                        {isSorted && direction === 'desc' ? '▼' : '▲'}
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
                        <tbody className="divide-y divide-slate-100">
                            {paginator.data.length === 0 ? (
                                <tr>
                                    <td colSpan={columns.length + 1} className="px-4 py-10 text-center text-slate-400">
                                        {emptyMessage}
                                    </td>
                                </tr>
                            ) : (
                                paginator.data.map((row, index) => {
                                    const rowNumber = rowOffset + index + 1;
                                    const record = row as Record<string, unknown>;
                                    return (
                                        <tr key={String(record.id ?? rowNumber)} className="align-top hover:bg-slate-50/60">
                                            <td className="px-3 py-3 text-center text-slate-500">{rowNumber}</td>
                                            {columns.map((column) => {
                                                let content: ReactNode;
                                                if (column.render) {
                                                    content = column.render(row, rowNumber);
                                                } else {
                                                    const value = record[column.key];
                                                    if (value === null || value === undefined || value === '') {
                                                        content = <span className="text-slate-400">-</span>;
                                                    } else if (typeof value === 'boolean') {
                                                        content = value ? 'Ya' : 'Tidak';
                                                    } else if (typeof value === 'number') {
                                                        content = value.toLocaleString('id-ID');
                                                    } else if (typeof value === 'string' || typeof value === 'number') {
                                                        content = value;
                                                    } else {
                                                        content = JSON.stringify(value);
                                                    }
                                                }
                                                return (
                                                    <td key={column.key} className={`px-3 py-3 text-slate-700 ${column.className ?? ''}`}>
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

                <div className="flex flex-col items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/60 px-3 py-3 text-sm text-slate-600 sm:flex-row">
                    <div>
                        Menampilkan <span className="font-medium">{paginator.from ?? 0}</span>-
                        <span className="font-medium">{paginator.to ?? 0}</span> dari{' '}
                        <span className="font-medium">{paginator.total}</span> data
                    </div>
                    <div className="flex items-center gap-1">
                        <button
                            type="button"
                            disabled={paginator.current_page <= 1}
                            onClick={() => updateQuery({ page: String(paginator.current_page - 1) }, false)}
                            className="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Sebelumnya
                        </button>
                        {pages.map((page) => (
                            <button
                                key={page}
                                type="button"
                                onClick={() => updateQuery({ page: String(page) }, false)}
                                className={
                                    page === paginator.current_page
                                        ? 'rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white'
                                        : 'rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium hover:bg-slate-50'
                                }
                            >
                                {page}
                            </button>
                        ))}
                        <button
                            type="button"
                            disabled={paginator.current_page >= paginator.last_page}
                            onClick={() => updateQuery({ page: String(paginator.current_page + 1) }, false)}
                            className="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}

export function FilterSelect({
    value,
    onChange,
    options,
    placeholder,
    ariaLabel,
}: {
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
    placeholder: string;
    ariaLabel: string;
}): ReactNode {
    return (
        <select
            value={value}
            aria-label={ariaLabel}
            onChange={(event) => onChange(event.target.value)}
            className={`${inputClass} w-auto max-w-48 py-2`}
        >
            <option value="">{placeholder}</option>
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}
