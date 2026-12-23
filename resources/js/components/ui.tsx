import { Link } from '@inertiajs/react';
import type { ButtonHTMLAttributes, ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

type Variant = 'primary' | 'secondary' | 'danger' | 'warning' | 'ghost';
export type ActionIcon =
    | 'edit'
    | 'delete'
    | 'toggle'
    | 'view'
    | 'form'
    | 'start'
    | 'return'
    | 'cancel';

const variants: Record<Variant, string> = {
    primary: 'bg-ember-600 text-white hover:bg-ember-700',
    secondary: 'border border-ink-300 bg-white text-ink-800 hover:bg-paper-50',
    danger: 'bg-clay-700 text-white hover:bg-clay-800',
    warning:
        'border border-ember-200 bg-ember-50 text-ember-800 hover:bg-ember-100',
    ghost: 'text-ink-700 hover:bg-paper-100 hover:text-ink-950',
};

const base =
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-md px-3.5 py-2 text-sm font-semibold transition-colors disabled:border-ink-200 disabled:bg-ink-100 disabled:text-ink-500';

export function buttonClass(
    variant: Variant = 'primary',
    className?: string,
): string {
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
        <button
            type={type}
            className={buttonClass(variant, className)}
            {...props}
        >
            {children}
        </button>
    );
}

const actionIcons: Record<ActionIcon, ReactNode> = {
    edit: (
        <>
            <path d="M12 20h9" />
            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" />
        </>
    ),
    delete: (
        <>
            <path d="M3 6h18" />
            <path d="M8 6V4h8v2M19 6l-1 14H6L5 6" />
            <path d="M10 11v5M14 11v5" />
        </>
    ),
    toggle: (
        <>
            <path d="M4 7h13l-3-3" />
            <path d="M20 17H7l3 3" />
        </>
    ),
    view: (
        <>
            <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" />
            <circle cx="12" cy="12" r="2.5" />
        </>
    ),
    form: (
        <>
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" />
            <path d="M14 2v6h6M8 13h8M8 17h8" />
        </>
    ),
    start: (
        <>
            <path d="M8 5v14l11-7Z" />
        </>
    ),
    return: (
        <>
            <path d="M9 7H5v4" />
            <path d="M5 11a8 8 0 1 1 2.34 5.66" />
        </>
    ),
    cancel: (
        <>
            <circle cx="12" cy="12" r="8" />
            <path d="m9 9 6 6M15 9l-6 6" />
        </>
    ),
};

export function ActionIconButton({
    icon,
    label,
    title = label,
    variant = 'secondary',
    className,
    ...props
}: Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'children'> & {
    icon: ActionIcon;
    label: string;
    variant?: Variant;
}): ReactNode {
    return (
        <Button
            {...props}
            variant={variant}
            aria-label={label}
            title={title}
            className={cn('h-9 min-h-9 w-9 p-0', className)}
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
                {actionIcons[icon]}
            </svg>
        </Button>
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

export function ActionIconLink({
    icon,
    label,
    title = label,
    variant = 'secondary',
    className,
    ...props
}: ComponentProps<typeof Link> & {
    icon: ActionIcon;
    label: string;
    variant?: Variant;
}): ReactNode {
    return (
        <Link
            {...props}
            aria-label={label}
            title={title}
            className={buttonClass(
                variant,
                cn('h-9 min-h-9 w-9 p-0', className),
            )}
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
                {actionIcons[icon]}
            </svg>
        </Link>
    );
}

export function Card({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}): ReactNode {
    return (
        <div
            className={cn(
                'rounded-lg border border-ink-200 bg-white',
                className,
            )}
        >
            {children}
        </div>
    );
}

export function Badge({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}): ReactNode {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-md border border-ink-200 bg-ink-50 px-2 py-0.5 text-xs font-semibold whitespace-nowrap text-ink-700',
                className,
            )}
        >
            {children}
        </span>
    );
}

export type AlertTone = 'success' | 'danger' | 'warning' | 'neutral';

const alertTones: Record<AlertTone, string> = {
    success: 'border-moss-200 bg-moss-50 text-moss-800',
    danger: 'border-clay-200 bg-clay-50 text-clay-800',
    warning: 'border-ember-200 bg-ember-50 text-ember-800',
    neutral: 'border-ink-200 bg-paper-50 text-ink-700',
};

export function Alert({
    tone = 'neutral',
    className,
    children,
    role,
}: {
    tone?: AlertTone;
    className?: string;
    children: ReactNode;
    role?: 'alert' | 'status';
}): ReactNode {
    return (
        <div
            role={role ?? (tone === 'danger' ? 'alert' : 'status')}
            className={cn(
                'rounded-lg border px-4 py-3 text-sm',
                alertTones[tone],
                className,
            )}
        >
            {children}
        </div>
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
            <span className="mb-1.5 block text-sm font-medium text-ink-800">
                {label}
                {required && (
                    <span className="ml-0.5 text-ember-700" aria-hidden="true">
                        *
                    </span>
                )}
            </span>
            {children}
            {hint && (
                <span className="mt-1.5 block text-xs text-ink-600">
                    {hint}
                </span>
            )}
            {error && (
                <span className="mt-1.5 block text-xs font-medium text-clay-700">
                    {error}
                </span>
            )}
        </label>
    );
}

export const inputClass =
    'min-h-11 w-full rounded-md border border-ink-300 bg-white px-3 py-2 text-sm text-ink-900 transition-colors placeholder:text-ink-500 focus:border-ember-600 disabled:border-ink-200 disabled:bg-ink-100 disabled:text-ink-500';
