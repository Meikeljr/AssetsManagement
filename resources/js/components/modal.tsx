import { useEffect, useId, useRef, type ReactNode } from 'react';
import { Button } from '@/components/ui';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

export function Modal({
    open,
    title,
    onClose,
    children,
    widthClass = 'max-w-lg',
}: {
    open: boolean;
    title: string;
    onClose: () => void;
    children: ReactNode;
    widthClass?: string;
}): ReactNode {
    const titleId = useId();
    const dialogRef = useRef<HTMLDivElement>(null);
    const onCloseRef = useRef(onClose);
    onCloseRef.current = onClose;

    useEffect(() => {
        if (!open) {
            return;
        }

        const previouslyFocused = document.activeElement as HTMLElement | null;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        dialogRef.current?.focus();

        const handler = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                onCloseRef.current();

                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const dialog = dialogRef.current;
            if (!dialog) {
                return;
            }

            const focusable = Array.from(
                dialog.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR),
            ).filter((element) => element.offsetParent !== null);

            if (focusable.length === 0) {
                event.preventDefault();
                dialog.focus();

                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            const active = document.activeElement;

            if (event.shiftKey) {
                if (active === first || active === dialog) {
                    event.preventDefault();
                    last.focus();
                }
            } else if (active === last) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', handler);

        return () => {
            document.removeEventListener('keydown', handler);
            document.body.style.overflow = previousOverflow;
            previouslyFocused?.focus?.();
        };
    }, [open]);

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/60 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                ref={dialogRef}
                tabIndex={-1}
                role="dialog"
                aria-modal="true"
                aria-labelledby={titleId}
                className={`max-h-[90dvh] w-full ${widthClass} overflow-y-auto rounded-lg border border-ink-200 bg-white shadow-lg`}
            >
                <div className="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-ink-200 bg-white px-5 py-3">
                    <h2 id={titleId} className="text-base font-semibold text-ink-950">
                        {title}
                    </h2>
                    <button
                        type="button"
                        onClick={onClose}
                        className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-ink-600 transition-colors hover:bg-paper-100 hover:text-ink-950"
                        aria-label="Tutup dialog"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            className="h-5 w-5"
                            aria-hidden="true"
                        >
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
                <div className="px-5 py-4">{children}</div>
            </div>
        </div>
    );
}

export function FormModal({
    open,
    title,
    onClose,
    onSubmit,
    processing,
    submitLabel = 'Simpan',
    children,
    widthClass,
}: {
    open: boolean;
    title: string;
    onClose: () => void;
    onSubmit: () => void;
    processing?: boolean;
    submitLabel?: string;
    children: ReactNode;
    widthClass?: string;
}): ReactNode {
    return (
        <Modal open={open} title={title} onClose={onClose} widthClass={widthClass}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    onSubmit();
                }}
                aria-busy={processing || undefined}
            >
                <div className="space-y-4">{children}</div>
                <div className="mt-5 flex flex-wrap justify-end gap-2 border-t border-ink-100 pt-4">
                    <Button variant="secondary" onClick={onClose} disabled={processing}>
                        Batal
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Memproses...' : submitLabel}
                    </Button>
                </div>
            </form>
        </Modal>
    );
}

export function ConfirmDialog({
    open,
    title,
    message,
    confirmLabel = 'Ya, lanjutkan',
    danger = true,
    processing,
    onConfirm,
    onClose,
}: {
    open: boolean;
    title: string;
    message: ReactNode;
    confirmLabel?: string;
    danger?: boolean;
    processing?: boolean;
    onConfirm: () => void;
    onClose: () => void;
}): ReactNode {
    return (
        <Modal open={open} title={title} onClose={onClose} widthClass="max-w-md">
            <div className="text-sm leading-relaxed text-ink-700">{message}</div>
            <div className="mt-5 flex flex-wrap justify-end gap-2 border-t border-ink-100 pt-4">
                <Button variant="secondary" onClick={onClose} disabled={processing}>
                    Batal
                </Button>
                <Button
                    variant={danger ? 'danger' : 'primary'}
                    onClick={onConfirm}
                    disabled={processing}
                >
                    {processing ? 'Memproses...' : confirmLabel}
                </Button>
            </div>
        </Modal>
    );
}
