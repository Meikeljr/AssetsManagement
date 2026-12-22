import { useEffect, type ReactNode } from 'react';
import { Button } from '@/components/ui';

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
    useEffect(() => {
        if (!open) {
            return;
        }

        const handler = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handler);

        return () => window.removeEventListener('keydown', handler);
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" onMouseDown={onClose}>
            <div
                className={`max-h-[90vh] w-full ${widthClass} overflow-y-auto rounded-xl bg-white shadow-xl`}
                onMouseDown={(event) => event.stopPropagation()}
                role="dialog"
                aria-modal="true"
            >
                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                    <h2 className="text-base font-semibold text-slate-800">{title}</h2>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded p-1 text-xl leading-none text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup"
                    >
                        ×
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
            >
                <div className="space-y-4">{children}</div>
                <div className="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4">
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
            <div className="text-sm text-slate-600">{message}</div>
            <div className="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4">
                <Button variant="secondary" onClick={onClose} disabled={processing}>
                    Batal
                </Button>
                <Button variant={danger ? 'danger' : 'primary'} onClick={onConfirm} disabled={processing}>
                    {processing ? 'Memproses...' : confirmLabel}
                </Button>
            </div>
        </Modal>
    );
}
