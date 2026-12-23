import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { dashboard, logout } from '@/routes';
import { password as changePasswordRoute } from '@/routes/account';
import { index as accountsIndex } from '@/routes/accounts';
import { index as employeesIndex } from '@/routes/employees';
import { index as itemGroupsIndex } from '@/routes/item-groups';
import { index as itemsIndex } from '@/routes/items';
import { create as itemsQrCreate } from '@/routes/items/qr';
import { form as maintenanceForm, list as maintenanceList } from '@/routes/maintenance';
import { index as realizationIndex } from '@/routes/maintenance/realization';
import { index as schedulesIndex } from '@/routes/maintenance/schedules';
import { index as masterIndex } from '@/routes/master';
import { index as mutationsIndex } from '@/routes/mutations';
import { index as reportsIndex } from '@/routes/reports';
import { buttonClass, Field, inputClass } from '@/components/ui';
import { FormModal } from '@/components/modal';
import { cn } from '@/lib/utils';
import type { AuthAccount, Flash } from '@/types';

type SharedProps = {
    appName: string;
    auth: { account: AuthAccount | null };
    flash: Flash;
};

type MenuLink = { label: string; href: string };
type MenuGroup = { label: string; icon: IconName; href?: string; items?: MenuLink[] };

type IconName = 'dashboard' | 'grid' | 'swap' | 'chart' | 'database' | 'wrench';

function NavIcon({
    name,
    className = 'h-4 w-4',
}: {
    name: IconName;
    className?: string;
}): ReactNode {
    const paths: Record<IconName, ReactNode> = {
        dashboard: (
            <>
                <rect x="3" y="3" width="7" height="7" rx="1" />
                <rect x="14" y="3" width="7" height="7" rx="1" />
                <rect x="3" y="14" width="7" height="7" rx="1" />
                <rect x="14" y="14" width="7" height="7" rx="1" />
            </>
        ),
        grid: (
            <>
                <rect x="3" y="3" width="8" height="8" rx="1" />
                <rect x="13" y="3" width="8" height="8" rx="1" />
                <rect x="3" y="13" width="8" height="8" rx="1" />
                <rect x="13" y="13" width="8" height="8" rx="1" />
            </>
        ),
        swap: (
            <>
                <path d="M4 7h15l-3-3" />
                <path d="M20 17H5l3 3" />
            </>
        ),
        chart: (
            <>
                <path d="M4 20V10" />
                <path d="M10 20V4" />
                <path d="M16 20v-7" />
                <path d="M22 20H2" />
            </>
        ),
        database: (
            <>
                <ellipse cx="12" cy="5" rx="8" ry="3" />
                <path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5" />
                <path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6" />
            </>
        ),
        wrench: (
            <>
                <path d="M14.7 6.3a4 4 0 0 0 5 5L21 21H10l-1.4-1.4A5 5 0 0 1 6 11.4L3 8.4 6.4 5l3 3a5 5 0 0 1 5.3-1.7Z" />
            </>
        ),
    };

    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={className}
            aria-hidden="true"
        >
            {paths[name]}
        </svg>
    );
}

function isLinkActive(currentUrl: string, href: string): boolean {
    const [currentPath, currentQuery = ''] = currentUrl.split('?');
    const [hrefPath, hrefQuery = ''] = href.split('?');

    if (hrefQuery !== '') {
        const currentParams = new URLSearchParams(currentQuery);
        const hrefParams = new URLSearchParams(hrefQuery);

        return (
            currentPath === hrefPath &&
            [...hrefParams.entries()].every(([key, value]) => currentParams.get(key) === value)
        );
    }

    return currentPath === hrefPath || currentPath.startsWith(`${hrefPath}/`);
}

export default function AppLayout({
    title,
    breadcrumb = [],
    actions,
    children,
}: {
    title: string;
    breadcrumb?: string[];
    actions?: ReactNode;
    children: ReactNode;
}): ReactNode {
    const page = usePage<SharedProps>();
    const { appName, auth, flash } = page.props;
    const account = auth.account;
    const can = account?.can ?? {};
    const url = page.url;
    const [openMenu, setOpenMenu] = useState<string | null>(null);
    const [accountOpen, setAccountOpen] = useState(false);
    const [passwordOpen, setPasswordOpen] = useState(false);
    const [mobileNav, setMobileNav] = useState(false);
    const navRef = useRef<HTMLDivElement>(null);
    const accountRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        setOpenMenu(null);
        setAccountOpen(false);
        setMobileNav(false);
    }, [url]);

    useEffect(() => {
        const handler = (event: MouseEvent) => {
            if (navRef.current && !navRef.current.contains(event.target as Node)) {
                setOpenMenu(null);
            }
            if (accountRef.current && !accountRef.current.contains(event.target as Node)) {
                setAccountOpen(false);
            }
        };
        document.addEventListener('mousedown', handler);

        return () => document.removeEventListener('mousedown', handler);
    }, []);

    useEffect(() => {
        const handler = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setAccountOpen(false);
                setOpenMenu(null);
                setMobileNav(false);
            }
        };
        document.addEventListener('keydown', handler);

        return () => document.removeEventListener('keydown', handler);
    }, []);

    const allMenus: MenuGroup[] = [
        { label: 'Dashboard', icon: 'dashboard', href: dashboard().url },
        { label: 'Item Group', icon: 'grid', href: itemGroupsIndex().url },
        {
            label: 'Transaksi Item',
            icon: 'swap',
            items: [
                { label: 'Penambahan Item', href: itemsIndex().url },
                { label: 'Mutasi Item', href: mutationsIndex().url },
            ],
        },
        {
            label: 'Report',
            icon: 'chart',
            items: [
                { label: 'By Item', href: reportsIndex({ type: 'item' }).url },
                { label: 'By User', href: reportsIndex({ type: 'user' }).url },
                { label: 'By Vendor', href: reportsIndex({ type: 'vendor' }).url },
                { label: 'By Category', href: reportsIndex({ type: 'category' }).url },
                { label: 'By Afiliasi', href: reportsIndex({ type: 'affiliation' }).url },
                { label: 'History by Item', href: reportsIndex({ type: 'history-item' }).url },
                { label: 'History by User', href: reportsIndex({ type: 'history-user' }).url },
            ],
        },
    ];

    if (can.view_master) {
        allMenus.push({
            label: 'Master',
            icon: 'database',
            items: [
                { label: 'Pengguna', href: employeesIndex().url },
                { label: 'Category', href: masterIndex('categories').url },
                { label: 'Merk / Brand', href: masterIndex('brands').url },
                { label: 'Vendor', href: masterIndex('vendors').url },
                { label: 'Warna', href: masterIndex('colors').url },
                { label: 'Afiliasi', href: masterIndex('affiliations').url },
                { label: 'Departemen', href: masterIndex('departments').url },
                { label: 'Lokasi', href: masterIndex('locations').url },
                ...(can.manage_accounts
                    ? [{ label: 'Akun Login', href: accountsIndex().url }]
                    : []),
            ],
        });
    }

    const maintenanceItems: MenuLink[] = [];
    if (can.view_schedules) {
        maintenanceItems.push(
            { label: 'Jadwal Maintenance', href: schedulesIndex().url },
            { label: 'Form Maintenance', href: maintenanceForm().url },
            { label: 'List Maintenance', href: maintenanceList().url },
        );
    }
    if (can.view_realization) {
        maintenanceItems.push({ label: 'Report Realisasi', href: realizationIndex().url });
    }
    if (maintenanceItems.length > 0) {
        allMenus.push({ label: 'Maintenance', icon: 'wrench', items: maintenanceItems });
    }

    const menus = allMenus;

    const active = (group: MenuGroup): boolean => {
        if (group.href) {
            return isLinkActive(url, group.href);
        }

        return (group.items ?? []).some((item) => isLinkActive(url, item.href));
    };

    const handleLogout = () => {
        router.post(logout().url, {}, { preserveScroll: false });
    };

    return (
        <div className="flex min-h-screen flex-col bg-paper-100 text-ink-900">
            <Head title={title} />
            <a
                href="#konten-utama"
                className="sr-only z-50 rounded-md bg-white px-3 py-2 text-sm font-semibold text-ink-900 focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Lewati ke konten
            </a>
            <header className="bg-ink-950 text-paper-50 print:hidden">
                <div className="mx-auto flex h-16 max-w-[1440px] items-center gap-3 px-4 sm:px-6">
                    <Link
                        href={dashboard().url}
                        className="flex min-w-0 flex-1 items-center gap-2.5 rounded-md py-1 md:flex-none"
                    >
                        <span
                            className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-ember-500 text-sm font-semibold text-ink-950"
                            aria-hidden="true"
                        >
                            IT
                        </span>
                        <span className="truncate text-base font-semibold">{appName}</span>
                    </Link>
                    <div className="flex shrink-0 items-center gap-1.5">
                        {account && (
                            <div className="relative" ref={accountRef}>
                                <button
                                    type="button"
                                    onClick={() => setAccountOpen((value) => !value)}
                                    aria-expanded={accountOpen}
                                    aria-controls="account-menu"
                                    aria-label={`Buka menu akun ${account.username}`}
                                    className="flex min-h-11 items-center gap-2 rounded-md px-1.5 text-sm transition-colors hover:bg-white/10 sm:px-2"
                                >
                                    <span
                                        className="flex h-9 w-9 items-center justify-center rounded-md border border-white/15 bg-ink-800 text-xs font-semibold text-paper-100"
                                        aria-hidden="true"
                                    >
                                        {account.username.slice(0, 2).toUpperCase()}
                                    </span>
                                    <span className="hidden text-left sm:block">
                                        <span className="block leading-tight font-medium">
                                            {account.username}
                                        </span>
                                        <span className="block text-xs leading-tight text-paper-300">
                                            {account.role_label}
                                        </span>
                                    </span>
                                    <svg
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                        className={cn(
                                            'h-4 w-4 text-paper-300 transition-transform',
                                            accountOpen && 'rotate-180',
                                        )}
                                        aria-hidden="true"
                                    >
                                        <path d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" />
                                    </svg>
                                </button>
                                {accountOpen && (
                                    <div
                                        id="account-menu"
                                        className="absolute right-0 z-50 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-lg border border-ink-200 bg-white p-1.5 text-ink-800 shadow-lg"
                                    >
                                        <div className="border-b border-ink-100 px-2.5 py-2">
                                            <p className="text-sm font-semibold text-ink-950">
                                                {account.username}
                                            </p>
                                            <p className="truncate text-xs text-ink-600">
                                                {account.email}
                                            </p>
                                            <p className="mt-1 text-xs font-medium text-ember-700">
                                                {account.role_label}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setAccountOpen(false);
                                                setPasswordOpen(true);
                                            }}
                                            className="flex min-h-11 w-full items-center rounded-md px-2.5 text-left text-sm text-ink-800 transition-colors hover:bg-paper-100"
                                        >
                                            Ganti Password
                                        </button>
                                        <button
                                            type="button"
                                            onClick={handleLogout}
                                            className="flex min-h-11 w-full items-center rounded-md px-2.5 text-left text-sm font-medium text-clay-700 transition-colors hover:bg-clay-50"
                                        >
                                            Logout
                                        </button>
                                    </div>
                                )}
                            </div>
                        )}
                        <button
                            type="button"
                            className="inline-flex h-11 w-11 items-center justify-center rounded-md text-paper-50 transition-colors hover:bg-white/10 md:hidden"
                            onClick={() => setMobileNav((value) => !value)}
                            aria-label={mobileNav ? 'Tutup navigasi' : 'Buka navigasi'}
                            aria-expanded={mobileNav}
                            aria-controls="primary-navigation"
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
                                {mobileNav ? (
                                    <path d="M6 6l12 12M18 6 6 18" />
                                ) : (
                                    <path d="M4 7h16M4 12h16M4 17h16" />
                                )}
                            </svg>
                        </button>
                    </div>
                </div>
            </header>

            <nav
                id="primary-navigation"
                aria-label="Navigasi utama"
                className="sticky top-0 z-40 border-b border-ink-200 bg-white print:hidden"
            >
                <div className="mx-auto max-w-[1440px] px-4 sm:px-6" ref={navRef}>
                    <div
                        className={cn(
                            'flex-col gap-1 py-2 md:flex-row md:flex-wrap md:items-center',
                            mobileNav ? 'flex' : 'hidden md:flex',
                        )}
                    >
                        {menus.map((group) => {
                            const isActive = active(group);
                            if (group.href) {
                                return (
                                    <Link
                                        key={group.label}
                                        href={group.href}
                                        aria-current={isActive ? 'page' : undefined}
                                        className={cn(
                                            'flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium transition-colors',
                                            isActive
                                                ? 'bg-paper-100 text-ink-950'
                                                : 'text-ink-700 hover:bg-paper-50 hover:text-ink-950',
                                        )}
                                    >
                                        <NavIcon name={group.icon} />
                                        {group.label}
                                    </Link>
                                );
                            }

                            const open = openMenu === group.label;
                            const menuId = `nav-${group.label.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;

                            return (
                                <div key={group.label} className="relative">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setOpenMenu(open ? null : group.label)
                                        }
                                        aria-expanded={open}
                                        aria-controls={menuId}
                                        className={cn(
                                            'flex min-h-11 w-full items-center justify-between gap-2 rounded-md px-3 text-sm font-medium transition-colors md:w-auto',
                                            isActive || open
                                                ? 'bg-paper-100 text-ink-950'
                                                : 'text-ink-700 hover:bg-paper-50 hover:text-ink-950',
                                        )}
                                    >
                                        <span className="flex items-center gap-2">
                                            <NavIcon name={group.icon} />
                                            {group.label}
                                        </span>
                                        <svg
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                            className={cn(
                                                'h-4 w-4 transition-transform',
                                                open && 'rotate-180',
                                            )}
                                            aria-hidden="true"
                                        >
                                            <path d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" />
                                        </svg>
                                    </button>
                                    {open && (
                                        <div
                                            id={menuId}
                                            className="relative mt-1 rounded-lg border border-ink-200 bg-white p-1.5 shadow-lg md:absolute md:top-full md:left-0 md:z-50 md:w-60"
                                        >
                                            {(group.items ?? []).map((item) => {
                                                const itemActive = isLinkActive(url, item.href);

                                                return (
                                                    <Link
                                                        key={item.href}
                                                        href={item.href}
                                                        aria-current={
                                                            itemActive ? 'page' : undefined
                                                        }
                                                        className={cn(
                                                            'flex min-h-11 items-center rounded-md px-3 text-sm transition-colors',
                                                            itemActive
                                                                ? 'bg-ember-50 font-semibold text-ember-800'
                                                                : 'text-ink-700 hover:bg-paper-50 hover:text-ink-950',
                                                        )}
                                                    >
                                                        {item.label}
                                                    </Link>
                                                );
                                            })}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            </nav>

            <main
                id="konten-utama"
                tabIndex={-1}
                className="mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 print:max-w-none print:p-0"
            >
                {flash?.success && (
                    <div
                        role="status"
                        className="mb-4 rounded-lg border border-moss-200 bg-moss-50 px-4 py-3 text-sm text-moss-800 print:hidden"
                    >
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div
                        role="alert"
                        className="mb-4 rounded-lg border border-clay-200 bg-clay-50 px-4 py-3 text-sm text-clay-800 print:hidden"
                    >
                        {flash.error}
                    </div>
                )}

                <div className="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end print:hidden">
                    <div className="min-w-0">
                        <nav
                            aria-label="Breadcrumb"
                            className="mb-2 flex flex-wrap items-center gap-1.5 text-xs text-ink-600"
                        >
                            <Link
                                href={dashboard().url}
                                className="rounded-sm transition-colors hover:text-ink-950 hover:underline"
                            >
                                Home
                            </Link>
                            {breadcrumb.map((crumb, index) => (
                                <span
                                    key={`${crumb}-${index}`}
                                    className="flex items-center gap-1.5"
                                >
                                    <span aria-hidden="true">/</span>
                                    <span>{crumb}</span>
                                </span>
                            ))}
                            <span className="flex items-center gap-1.5">
                                <span aria-hidden="true">/</span>
                                <span
                                    aria-current="page"
                                    className="font-medium text-ink-800"
                                >
                                    {title}
                                </span>
                            </span>
                        </nav>
                        <div className="border-l-[3px] border-ember-600 pl-3">
                            <h1 className="text-2xl leading-tight font-semibold text-ink-950 sm:text-[1.75rem]">
                                {title}
                            </h1>
                        </div>
                    </div>
                    {actions && (
                        <div className="flex flex-wrap items-center gap-2">{actions}</div>
                    )}
                </div>

                {children}
            </main>

            <footer className="border-t border-ink-200 bg-white py-4 text-center text-xs text-ink-600 print:hidden">
                {appName} &copy; {new Date().getFullYear()}
            </footer>

            <ChangePasswordModal open={passwordOpen} onClose={() => setPasswordOpen(false)} />
        </div>
    );
}

function ChangePasswordModal({ open, onClose }: { open: boolean; onClose: () => void }): ReactNode {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = () => {
        form.post(changePasswordRoute().url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                form.clearErrors();
                onClose();
            },
        });
    };

    return (
        <FormModal
            open={open}
            title="Ganti Password"
            onClose={onClose}
            onSubmit={submit}
            processing={form.processing}
            submitLabel="Simpan Password"
        >
            <Field label="Password Saat Ini" required error={form.errors.current_password}>
                <input
                    type="password"
                    className={inputClass}
                    value={form.data.current_password}
                    onChange={(event) => form.setData('current_password', event.target.value)}
                    autoComplete="current-password"
                />
            </Field>
            <Field
                label="Password Baru"
                required
                error={form.errors.password}
                hint="Minimal 8 karakter."
            >
                <input
                    type="password"
                    className={inputClass}
                    value={form.data.password}
                    onChange={(event) => form.setData('password', event.target.value)}
                    autoComplete="new-password"
                />
            </Field>
            <Field
                label="Konfirmasi Password Baru"
                required
                error={form.errors.password_confirmation}
            >
                <input
                    type="password"
                    className={inputClass}
                    value={form.data.password_confirmation}
                    onChange={(event) =>
                        form.setData('password_confirmation', event.target.value)
                    }
                    autoComplete="new-password"
                />
            </Field>
        </FormModal>
    );
}

export function ExportButton({
    href,
    label = 'Export XLSX',
}: {
    href: string;
    label?: string;
}): ReactNode {
    return (
        <a href={href} className={buttonClass('secondary')}>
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
                <path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
            </svg>
            {label}
        </a>
    );
}

export const quickQrLink = (): string => itemsQrCreate().url;
