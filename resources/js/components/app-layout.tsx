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
import { Button, Field, inputClass } from '@/components/ui';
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

function NavIcon({ name, className = 'h-4 w-4' }: { name: IconName; className?: string }): ReactNode {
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
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className={className}>
            {paths[name]}
        </svg>
    );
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
    const role = account?.role;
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
                ...(can.manage_accounts ? [{ label: 'Akun Login', href: accountsIndex().url }] : []),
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
            if (group.href === '/dashboard') {
                return url.startsWith('/dashboard');
            }

            return url.startsWith(group.href);
        }

        return (group.items ?? []).some((item) => {
            const base = item.href.split('?')[0];

            if (base === '/items' || base === '/mutations' || base === '/reports') {
                return url.startsWith(base);
            }

            return url.startsWith(base);
        });
    };

    const handleLogout = () => {
        router.post(logout().url, {}, { preserveScroll: false });
    };

    return (
        <div className="flex min-h-screen flex-col bg-slate-100 text-slate-800">
            <Head title={title} />
            <header className="bg-slate-900 text-white">
                <div className="mx-auto flex h-14 max-w-[1440px] items-center justify-between px-4">
                    <Link href={dashboard().url} className="flex items-center gap-2.5">
                        <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 text-sm font-bold">
                            IT
                        </span>
                        <span className="text-lg font-semibold tracking-wide">{appName}</span>
                    </Link>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            className="rounded-lg p-2 text-slate-200 hover:bg-slate-800 md:hidden"
                            onClick={() => setMobileNav((value) => !value)}
                            aria-label="Menu"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" className="h-5 w-5">
                                <path d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        {account && (
                            <div className="relative" ref={accountRef}>
                                <button
                                    type="button"
                                    onClick={() => setAccountOpen((value) => !value)}
                                    className="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-800"
                                >
                                    <span className="flex h-8 w-8 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold uppercase">
                                        {account.username.slice(0, 2)}
                                    </span>
                                    <span className="hidden text-left sm:block">
                                        <span className="block leading-tight font-medium">{account.username}</span>
                                        <span className="block text-xs leading-tight text-slate-400">{account.role_label}</span>
                                    </span>
                                    <svg viewBox="0 0 20 20" fill="currentColor" className="h-4 w-4 text-slate-400">
                                        <path d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" />
                                    </svg>
                                </button>
                                {accountOpen && (
                                    <div className="absolute right-0 z-50 mt-2 w-56 rounded-lg border border-slate-200 bg-white py-1 text-slate-700 shadow-lg">
                                        <div className="border-b border-slate-100 px-3 py-2">
                                            <p className="text-sm font-semibold text-slate-800">{account.username}</p>
                                            <p className="truncate text-xs text-slate-500">{account.email}</p>
                                            <p className="mt-1 text-xs text-blue-600">{account.role_label}</p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setAccountOpen(false);
                                                setPasswordOpen(true);
                                            }}
                                            className="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50"
                                        >
                                            Ganti Password
                                        </button>
                                        <button
                                            type="button"
                                            onClick={handleLogout}
                                            className="block w-full px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50"
                                        >
                                            Logout
                                        </button>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                </div>
            </header>

            <nav className="sticky top-0 z-40 border-b border-slate-200 bg-white shadow-sm" ref={navRef}>
                <div className={cn('mx-auto max-w-[1440px] px-4', mobileNav ? 'block' : 'hidden md:block')}>
                    <div className="flex flex-col py-1 md:flex-row md:flex-wrap md:items-center md:gap-0.5">
                        {menus.map((group) => {
                            const isActive = active(group);
                            if (group.href) {
                                return (
                                    <Link
                                        key={group.label}
                                        href={group.href}
                                        className={cn(
                                            'flex items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium transition',
                                            isActive ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                        )}
                                    >
                                        <NavIcon name={group.icon} />
                                        {group.label}
                                    </Link>
                                );
                            }

                            const open = openMenu === group.label;

                            return (
                                <div key={group.label} className="relative">
                                    <button
                                        type="button"
                                        onClick={() => setOpenMenu(open ? null : group.label)}
                                        className={cn(
                                            'flex w-full items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium transition md:w-auto',
                                            isActive || open ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                                        )}
                                    >
                                        <NavIcon name={group.icon} />
                                        {group.label}
                                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-3.5 w-3.5">
                                            <path d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" />
                                        </svg>
                                    </button>
                                    {open && (
                                        <div className="absolute left-0 z-50 mt-1 w-56 rounded-lg border border-slate-200 bg-white py-1 shadow-lg md:left-0">
                                            {(group.items ?? []).map((item) => (
                                                <Link
                                                    key={item.href}
                                                    href={item.href}
                                                    className={cn(
                                                        'block px-3 py-2 text-sm hover:bg-slate-50',
                                                        url === item.href || url.startsWith(item.href.split('?')[0]) && item.href.includes('type=')
                                                            ? 'bg-blue-50 font-medium text-blue-700'
                                                            : 'text-slate-600',
                                                    )}
                                                >
                                                    {item.label}
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            </nav>

            <main className="mx-auto w-full max-w-[1440px] flex-1 px-4 py-5">
                {flash?.success && (
                    <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {flash.error}
                    </div>
                )}

                <div className="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <div>
                        <nav className="mb-1 flex flex-wrap items-center gap-1 text-xs text-slate-500">
                            <Link href={dashboard().url} className="hover:text-blue-600">
                                Home
                            </Link>
                            {breadcrumb.map((crumb) => (
                                <span key={crumb} className="flex items-center gap-1">
                                    <span>/</span>
                                    <span>{crumb}</span>
                                </span>
                            ))}
                            <span>/</span>
                            <span className="font-medium text-slate-700">{title}</span>
                        </nav>
                        <h1 className="text-2xl font-bold text-slate-800">{title}</h1>
                    </div>
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </div>

                {children}
            </main>

            <footer className="border-t border-slate-200 bg-white py-3 text-center text-xs text-slate-500">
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
        <FormModal open={open} title="Ganti Password" onClose={onClose} onSubmit={submit} processing={form.processing} submitLabel="Simpan Password">
            <Field label="Password Saat Ini" required error={form.errors.current_password}>
                <input
                    type="password"
                    className={inputClass}
                    value={form.data.current_password}
                    onChange={(event) => form.setData('current_password', event.target.value)}
                    autoComplete="current-password"
                />
            </Field>
            <Field label="Password Baru" required error={form.errors.password} hint="Minimal 8 karakter.">
                <input
                    type="password"
                    className={inputClass}
                    value={form.data.password}
                    onChange={(event) => form.setData('password', event.target.value)}
                    autoComplete="new-password"
                />
            </Field>
            <Field label="Konfirmasi Password Baru" required error={form.errors.password_confirmation}>
                <input
                    type="password"
                    className={inputClass}
                    value={form.data.password_confirmation}
                    onChange={(event) => form.setData('password_confirmation', event.target.value)}
                    autoComplete="new-password"
                />
            </Field>
        </FormModal>
    );
}

export function ExportButton({ href, label = 'Export XLSX' }: { href: string; label?: string }): ReactNode {
    return (
        <Button variant="secondary" onClick={() => window.location.assign(href)}>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="h-4 w-4">
                <path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
            </svg>
            {label}
        </Button>
    );
}

export const quickQrLink = (): string => itemsQrCreate().url;
