import { Link, router, useForm } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { ConfirmDialog, FormModal } from '@/components/modal';
import { Badge, Button, Field, inputClass } from '@/components/ui';
import { buildQuery } from '@/lib/format';
import { create as createQr } from '@/routes/items/qr';
import { destroy, exportMethod as itemsExport, index, show as itemShow, store, update } from '@/routes/items';
import { show as itemGroupShow } from '@/routes/item-groups';
import type { Paginated } from '@/types';

type ItemRow = {
    id: number;
    code: string;
    name: string;
    item_group_id: number;
    item_group: string | null;
    purchase_date: string;
    purchase_date_formatted: string;
    color_id: number | null;
    color: string | null;
    specification: string;
    vendor_id: number | null;
    vendor: string | null;
    price: number | null;
    quality: string;
    status: string;
    status_label: string;
    status_class: string;
    disposed_at: string | null;
    disposal_reason: string | null;
    has_qr: boolean;
    has_history: boolean;
    holder: string | null;
};

type Filters = {
    search: string;
    item_group_id: number | null;
    category_id: number | null;
    brand_id: number | null;
    status: string;
    quality: string;
    purchase_start: string | null;
    purchase_end: string | null;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    items: Paginated<ItemRow>;
    filters: Filters;
    options: {
        itemGroups: { id: number; name: string; department: string | null; category: string | null; brand: string | null }[];
        colors: { id: number; name: string; is_active: boolean }[];
        vendors: { id: number; name: string; is_active: boolean }[];
        categories: { id: number; name: string }[];
        brands: { id: number; name: string }[];
    };
    canManage: boolean;
};

type ItemFormData = {
    name: string;
    item_group_id: string;
    vendor_id: string;
    color_id: string;
    purchase_date: string;
    specification: string;
    price: string;
    quality: string;
    status: string;
    disposed_at: string;
    disposal_reason: string;
};

const emptyForm: ItemFormData = {
    name: '',
    item_group_id: '',
    vendor_id: '',
    color_id: '',
    purchase_date: new Date().toISOString().slice(0, 10),
    specification: '',
    price: '',
    quality: 'Baik',
    status: 'Available',
    disposed_at: '',
    disposal_reason: '',
};

export default function ItemsIndex({ items, filters, options, canManage }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<ItemRow | null>(null);
    const [deleting, setDeleting] = useState<ItemRow | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);
    const [qrProcessing, setQrProcessing] = useState(false);
    const [dateFilters, setDateFilters] = useState({
        purchase_start: filters.purchase_start ?? '',
        purchase_end: filters.purchase_end ?? '',
    });

    const form = useForm<ItemFormData>(emptyForm);

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            buildQuery({ ...filters, [key]: value === '' || value === null ? undefined : value }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const applyDateFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            index().url,
            buildQuery({
                ...filters,
                purchase_start: dateFilters.purchase_start || undefined,
                purchase_end: dateFilters.purchase_end || undefined,
            }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const exportHref = `${itemsExport().url}${buildQuery(filters) ? `?${new URLSearchParams(
        Object.entries(buildQuery(filters)).map(([key, value]) => [key, String(value)]),
    ).toString()}` : ''}`;

    const openCreate = () => {
        setEditing(null);
        form.setData({ ...emptyForm });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: ItemRow) => {
        setEditing(row);
        form.setData({
            name: row.name,
            item_group_id: String(row.item_group_id),
            vendor_id: row.vendor_id ? String(row.vendor_id) : '',
            color_id: row.color_id ? String(row.color_id) : '',
            purchase_date: row.purchase_date,
            specification: row.specification,
            price: row.price !== null ? String(row.price) : '',
            quality: row.quality,
            status: row.status,
            disposed_at: row.disposed_at ?? '',
            disposal_reason: row.disposal_reason ?? '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submit = () => {
        if (editing) {
            form.put(update(editing.id).url, {
                preserveScroll: true,
                onSuccess: () => setModalOpen(false),
            });
        } else {
            form.post(store().url, {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset();
                    setModalOpen(false);
                },
            });
        }
    };

    const confirmDelete = () => {
        if (!deleting) {
            return;
        }
        setDeleteProcessing(true);
        router.delete(destroy(deleting.id).url, {
            preserveScroll: true,
            onFinish: () => {
                setDeleteProcessing(false);
                setDeleting(null);
            },
        });
    };

    const checkAndCreateQr = () => {
        setQrProcessing(true);
        router.post(createQr().url, {}, { onFinish: () => setQrProcessing(false) });
    };

    const editStatusOptions = (() => {
        if (!editing) {
            return [];
        }
        if (editing.status === 'Used') {
            return [{ value: 'Used', label: 'Used' }];
        }
        if (editing.status === 'Dimusnahkan') {
            return [{ value: 'Dimusnahkan', label: 'Dimusnahkan' }];
        }
        return [
            { value: 'Available', label: 'Available' },
            { value: 'Perbaikan', label: 'Perbaikan' },
            { value: 'Dimusnahkan', label: 'Dimusnahkan' },
        ];
    })();

    const columns: Column<ItemRow>[] = [
        {
            key: 'code',
            label: 'Kode Item',
            sortable: true,
            render: (row) => (
                <div>
                    <Link href={itemShow(row.id).url} className="font-mono text-xs font-semibold text-blue-600 hover:underline">
                        {row.code}
                    </Link>
                    {row.holder && <p className="mt-0.5 text-[11px] text-slate-400">Dipegang: {row.holder}</p>}
                </div>
            ),
        },
        {
            key: 'name',
            label: 'Item',
            sortable: true,
            render: (row) => (
                <div>
                    <p className="font-medium text-slate-800">{row.name}</p>
                    {row.item_group && (
                        <Link href={itemGroupShow(row.item_group_id).url} className="text-xs text-slate-500 hover:text-blue-600">
                            {row.item_group}
                        </Link>
                    )}
                </div>
            ),
        },
        { key: 'purchase_date', label: 'Tanggal Pembelian', sortable: true, render: (row) => <span className="whitespace-nowrap">{row.purchase_date_formatted}</span> },
        { key: 'color', label: 'Warna', render: (row) => row.color ?? '-' },
        { key: 'specification', label: 'Spesifikasi', className: 'max-w-xs', render: (row) => <span className="line-clamp-2 text-slate-600">{row.specification}</span> },
        { key: 'vendor', label: 'Vendor', render: (row) => row.vendor ?? '-' },
        { key: 'quality', label: 'Kualitas', sortable: true, render: (row) => <Badge className={row.quality === 'Baik' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700'}>{row.quality}</Badge> },
        {
            key: 'status',
            label: 'Status',
            sortable: true,
            render: (row) => <Badge className={row.status_class}>{row.status_label}</Badge>,
        },
        {
            key: 'actions',
            label: 'Actions',
            render: (row) =>
                canManage ? (
                    <div className="flex flex-wrap items-center gap-1.5">
                        <Button variant="primary" className="px-2.5 py-1 text-xs" onClick={() => openEdit(row)}>
                            Edit
                        </Button>
                        <Button variant="danger" className="px-2.5 py-1 text-xs" onClick={() => setDeleting(row)}>
                            Hapus
                        </Button>
                    </div>
                ) : (
                    <Link href={itemShow(row.id).url} className="text-xs font-medium text-blue-600 hover:underline">
                        Detail
                    </Link>
                ),
        },
    ];

    return (
        <AppLayout
            title="Penambahan Item"
            breadcrumb={['Transaksi Item']}
            actions={
                <>
                    <ExportButton href={exportHref} />
                    {canManage && (
                        <>
                            <Button variant="secondary" onClick={checkAndCreateQr} disabled={qrProcessing}>
                                {qrProcessing ? 'Memeriksa...' : 'Check and Create QR'}
                            </Button>
                            <Button onClick={openCreate}>
                                <span className="text-base leading-none">+</span> Tambah Item
                            </Button>
                        </>
                    )}
                </>
            }
        >
            <DataTable
                columns={columns}
                paginator={items}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari kode, nama item, spesifikasi, vendor..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter item group"
                            placeholder="Semua Item Group"
                            value={filters.item_group_id ? String(filters.item_group_id) : ''}
                            onChange={(value) => applyFilter('item_group_id', value)}
                            options={options.itemGroups.map((group) => ({ value: String(group.id), label: group.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter kategori"
                            placeholder="Semua Kategori"
                            value={filters.category_id ? String(filters.category_id) : ''}
                            onChange={(value) => applyFilter('category_id', value)}
                            options={options.categories.map((item) => ({ value: String(item.id), label: item.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter merk"
                            placeholder="Semua Merk"
                            value={filters.brand_id ? String(filters.brand_id) : ''}
                            onChange={(value) => applyFilter('brand_id', value)}
                            options={options.brands.map((item) => ({ value: String(item.id), label: item.name }))}
                        />
                        <FilterSelect
                            ariaLabel="Filter status"
                            placeholder="Semua Status"
                            value={filters.status}
                            onChange={(value) => applyFilter('status', value)}
                            options={[
                                { value: 'Available', label: 'Available' },
                                { value: 'Used', label: 'Used' },
                                { value: 'Perbaikan', label: 'Perbaikan' },
                                { value: 'Dimusnahkan', label: 'Dimusnahkan' },
                            ]}
                        />
                        <FilterSelect
                            ariaLabel="Filter kualitas"
                            placeholder="Semua Kualitas"
                            value={filters.quality}
                            onChange={(value) => applyFilter('quality', value)}
                            options={[
                                { value: 'Baik', label: 'Baik' },
                                { value: 'Rusak', label: 'Rusak' },
                            ]}
                        />
                        <form onSubmit={applyDateFilters} className="flex flex-wrap items-center gap-1.5">
                            <input
                                type="date"
                                aria-label="Tanggal pembelian mulai"
                                value={dateFilters.purchase_start}
                                onChange={(event) => setDateFilters((prev) => ({ ...prev, purchase_start: event.target.value }))}
                                className={`${inputClass} w-auto py-1.5`}
                            />
                            <span className="text-xs text-slate-400">s/d</span>
                            <input
                                type="date"
                                aria-label="Tanggal pembelian sampai"
                                value={dateFilters.purchase_end}
                                onChange={(event) => setDateFilters((prev) => ({ ...prev, purchase_end: event.target.value }))}
                                className={`${inputClass} w-auto py-1.5`}
                            />
                            <Button type="submit" variant="secondary" className="py-1.5 text-xs">
                                Terapkan
                            </Button>
                        </form>
                    </>
                }
            />

            <FormModal
                open={modalOpen}
                title={editing ? `Edit Item ${editing.code}` : 'Tambah Item'}
                onClose={() => setModalOpen(false)}
                onSubmit={submit}
                processing={form.processing}
                widthClass="max-w-2xl"
            >
                {editing && <p className="rounded-md bg-slate-50 px-3 py-2 text-xs text-slate-600">Kode Item: <span className="font-mono font-semibold">{editing.code}</span></p>}
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Nama Item" required error={form.errors.name} hint="Contoh: Asus A1404Z" className="sm:col-span-2">
                        <input className={inputClass} value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
                    </Field>
                    <Field label="Item Group" required error={form.errors.item_group_id}>
                        <select className={inputClass} value={form.data.item_group_id} onChange={(event) => form.setData('item_group_id', event.target.value)}>
                            <option value="">Pilih item group</option>
                            {options.itemGroups.map((group) => (
                                <option key={group.id} value={group.id}>
                                    {group.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Tanggal Pembelian" required error={form.errors.purchase_date}>
                        <input type="date" className={inputClass} value={form.data.purchase_date} onChange={(event) => form.setData('purchase_date', event.target.value)} />
                    </Field>
                    <Field label="Warna" error={form.errors.color_id}>
                        <select className={inputClass} value={form.data.color_id} onChange={(event) => form.setData('color_id', event.target.value)}>
                            <option value="">- Pilih warna -</option>
                            {options.colors.map((color) => (
                                <option key={color.id} value={color.id}>
                                    {color.name}
                                    {!color.is_active ? ' (nonaktif)' : ''}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Vendor" error={form.errors.vendor_id}>
                        <select className={inputClass} value={form.data.vendor_id} onChange={(event) => form.setData('vendor_id', event.target.value)}>
                            <option value="">- Pilih vendor -</option>
                            {options.vendors.map((vendor) => (
                                <option key={vendor.id} value={vendor.id}>
                                    {vendor.name}
                                    {!vendor.is_active ? ' (nonaktif)' : ''}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Kualitas" required error={form.errors.quality} hint="Pilih dari daftar atau ketik nilai lain.">
                        <input
                            className={inputClass}
                            list="quality-options"
                            value={form.data.quality}
                            onChange={(event) => form.setData('quality', event.target.value)}
                        />
                        <datalist id="quality-options">
                            <option value="Baik" />
                            <option value="Rusak" />
                        </datalist>
                    </Field>
                    <Field label="Harga (Rupiah)" error={form.errors.price} hint="Boleh kosong untuk data lama.">
                        <input
                            type="number"
                            min="0"
                            step="1"
                            className={inputClass}
                            value={form.data.price}
                            onChange={(event) => form.setData('price', event.target.value)}
                            placeholder="0"
                        />
                    </Field>
                    <Field label="Spesifikasi" required error={form.errors.specification} className="sm:col-span-2">
                        <textarea
                            className={`${inputClass} min-h-24`}
                            value={form.data.specification}
                            onChange={(event) => form.setData('specification', event.target.value)}
                            placeholder="Prosesor, RAM, storage, dan detail lain..."
                        />
                    </Field>
                    {editing && (
                        <>
                            <Field label="Status" error={form.errors.status}>
                                <select
                                    className={inputClass}
                                    value={form.data.status}
                                    disabled={editing.status === 'Used' || editing.status === 'Dimusnahkan'}
                                    onChange={(event) => form.setData('status', event.target.value)}
                                >
                                    {editStatusOptions.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                                <span className="mt-1 block text-xs text-slate-500">
                                    {editing.status === 'Used'
                                        ? 'Status Used hanya berubah melalui pengembalian mutasi.'
                                        : editing.status === 'Dimusnahkan'
                                          ? 'Item yang sudah dimusnahkan tidak dapat diubah statusnya.'
                                          : 'Status Used hanya dapat diubah melalui mutasi.'}
                                </span>
                            </Field>
                            {form.data.status === 'Dimusnahkan' && (
                                <>
                                    <Field label="Tanggal Pemusnahan" required error={form.errors.disposed_at}>
                                        <input
                                            type="date"
                                            className={inputClass}
                                            value={form.data.disposed_at}
                                            onChange={(event) => form.setData('disposed_at', event.target.value)}
                                        />
                                    </Field>
                                    <Field label="Alasan Pemusnahan" required error={form.errors.disposal_reason} className="sm:col-span-2">
                                        <textarea
                                            className={`${inputClass} min-h-20`}
                                            value={form.data.disposal_reason}
                                            onChange={(event) => form.setData('disposal_reason', event.target.value)}
                                            placeholder="Contoh: komponen mati total dan tidak layak diperbaiki"
                                        />
                                    </Field>
                                </>
                            )}
                        </>
                    )}
                </div>
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title="Hapus Item"
                message={
                    <span>
                        Yakin ingin menghapus item <strong>{deleting?.code}</strong> - {deleting?.name}? Item yang memiliki riwayat mutasi atau maintenance tidak dapat dihapus.
                    </span>
                }
                confirmLabel="Hapus"
                processing={deleteProcessing}
                onClose={() => setDeleting(null)}
                onConfirm={confirmDelete}
            />
        </AppLayout>
    );
}
