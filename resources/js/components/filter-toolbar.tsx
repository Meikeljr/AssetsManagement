import { useEffect, useId, useRef, useState, type ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type FilterChip = {
    key: string;
    label: string;
    onRemove: () => void;
};

export function FilterToolbar({
    search,
    onSearchChange,
    searchPlaceholder = 'Cari...',
    activeFilters = [],
    filterContent,
    onReset,
    onApply,
}: {
    search: string;
    onSearchChange: (value: string) => void;
    searchPlaceholder?: string;
    activeFilters?: FilterChip[];
    filterContent?: ReactNode;
    onReset?: () => void;
    onApply?: () => void;
}): ReactNode {
    const [open, setOpen] = useState(false);
    const [searchDraft, setSearchDraft] = useState(search);
    const toolbarRef = useRef<HTMLDivElement>(null);
    const filterButtonRef = useRef<HTMLButtonElement>(null);
    const onSearchChangeRef = useRef(onSearchChange);
    const popoverId = useId();
    onSearchChangeRef.current = onSearchChange;

    useEffect(() => {
        setSearchDraft(search);
    }, [search]);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            if (searchDraft !== search) {
                onSearchChangeRef.current(searchDraft);
            }
        }, 300);

        return () => window.clearTimeout(timer);
    }, [searchDraft, search]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const handlePointerDown = (event: MouseEvent) => {
            if (!toolbarRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                filterButtonRef.current?.focus();
            }
        };

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    return (
        <div ref={toolbarRef} className="relative" aria-label="Toolbar filter">
            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                <label className="relative block w-full sm:w-[280px]">
                    <span className="sr-only">Cari</span>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.8"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-ink-500"
                        aria-hidden="true"
                    >
                        <circle cx="11" cy="11" r="6.5" />
                        <path d="m16 16 4 4" />
                    </svg>
                    <input
                        type="search"
                        value={searchDraft}
                        onChange={(event) => setSearchDraft(event.target.value)}
                        placeholder={searchPlaceholder}
                        className="h-9 w-full rounded-lg border border-ink-200 bg-white pr-3 pl-9 text-sm text-ink-900 outline-none placeholder:text-ink-500 focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                    />
                </label>

                {filterContent && (
                    <button
                        ref={filterButtonRef}
                        type="button"
                        aria-expanded={open}
                        aria-controls={popoverId}
                        onClick={() => setOpen((value) => !value)}
                        className="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-ink-200 bg-white px-3 text-sm font-medium text-ink-800 outline-none hover:bg-paper-50 focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            className="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path d="M4 5h16M7 12h10M10 19h4" />
                        </svg>
                        Filter
                        {activeFilters.length > 0 && (
                            <span className="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-ember-600 px-1.5 text-xs font-semibold text-white">
                                {activeFilters.length}
                            </span>
                        )}
                    </button>
                )}
            </div>

            {activeFilters.length > 0 && (
                <div
                    className="mt-2 flex flex-wrap gap-1.5"
                    aria-label="Filter aktif"
                >
                    {activeFilters.map((filter) => (
                        <span
                            key={filter.key}
                            className="inline-flex h-7 items-center gap-1 rounded-md border border-ink-200 bg-paper-50 pr-1 pl-2.5 text-xs font-medium text-ink-700"
                        >
                            {filter.label}
                            <button
                                type="button"
                                onClick={filter.onRemove}
                                className="inline-flex h-6 w-6 items-center justify-center rounded-sm text-ink-500 outline-none hover:bg-ink-100 hover:text-ink-950 focus:ring-2 focus:ring-blue-600/15"
                                aria-label={`Hapus filter ${filter.label}`}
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

            {open && filterContent && (
                <div
                    id={popoverId}
                    role="dialog"
                    aria-label="Filter data"
                    className={cn(
                        'absolute z-40 mt-2 w-[calc(100vw-2rem)] rounded-lg border border-ink-200 bg-white p-4 shadow-lg sm:w-80',
                        'left-0',
                    )}
                >
                    <div className="space-y-3">{filterContent}</div>
                    <div className="mt-4 flex items-center justify-between gap-2 border-t border-ink-100 pt-3">
                        <button
                            type="button"
                            onClick={() => {
                                onReset?.();
                                setOpen(false);
                            }}
                            className="inline-flex h-9 items-center justify-center rounded-lg border border-ink-200 px-3 text-sm font-medium text-ink-700 outline-none hover:bg-paper-50 focus:border-ember-600 focus:ring-2 focus:ring-ember-600/15"
                        >
                            Reset
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                onApply?.();
                                setOpen(false);
                            }}
                            className="inline-flex h-9 items-center justify-center rounded-lg border border-ember-600 bg-ember-600 px-3 text-sm font-semibold text-white outline-none hover:bg-ember-700 focus:ring-2 focus:ring-ember-600/30"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
