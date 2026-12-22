import { Link } from '@inertiajs/react';
import type { ButtonHTMLAttributes, ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Variant = 'primary' | 'secondary' | 'danger' | 'warning' | 'ghost';

const variants: Record<Variant, string> = {
    primary: 'bg-blue-600 text-white hover:bg-blue-700 focus-visible:ring-blue-500',
    secondary: 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-slate-400',
    danger: 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
    warning: 'bg-orange-500 text-white hover:bg-orange-600 focus-visible:ring-orange-400',
    ghost: 'text-slate-600 hover:bg-slate-100 focus-visible:ring-slate-400',
};

const base =
    'inline-flex items-center justify-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium transition focus-visible:ring-2 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50';

export function buttonClass(variant: Variant = 'primary', className?: string): string {
    return cn(base, variants[variant], className);
}

export function Button({
    variant = 'primary',
    className,
    children,
    type = 'button',
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: Variant }): ReactNode {
    return (
        <button type={type} className={buttonClass(variant, className)} {...props}>
            {children}
        </button>
    );
}

export function ButtonLink({
    variant = 'primary',
    className,
    children,
    ...props
}: ComponentProps<typeof Link> & { variant?: Variant }): ReactNode {
    return (
        <Link className={buttonClass(variant, className)} {...props}>
            {children}
        </Link>
    );
}

export function Card({ className, children }: { className?: string; children: ReactNode }): ReactNode {
    return <div className={cn('rounded-xl border border-slate-200 bg-white shadow-sm', className)}>{children}</div>;
}

export function Badge({ className, children }: { className?: string; children: ReactNode }): ReactNode {
    return (
        <span className={cn('inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap', className)}>
            {children}
        </span>
    );
}

export function Field({
    label,
    error,
    required,
    hint,
    children,
    className,
}: {
    label: string;
    error?: string;
    required?: boolean;
    hint?: string;
    children: ReactNode;
    className?: string;
}): ReactNode {
    return (
        <label className={cn('block', className)}>
            <span className="mb-1 block text-sm font-medium text-slate-700">
                {label}
                {required && <span className="ml-0.5 text-red-500">*</span>}
            </span>
            {children}
            {hint && <span className="mt-1 block text-xs text-slate-500">{hint}</span>}
            {error && <span className="mt-1 block text-xs text-red-600">{error}</span>}
        </label>
    );
}

export const inputClass =
    'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-100 disabled:text-slate-500';
