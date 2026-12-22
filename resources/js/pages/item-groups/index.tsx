import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { DataTable, FilterSelect, type Column } from '@/components/data-table';
import { ConfirmDialog, FormModal } from '@/components/modal';
import { Badge, Button, Card, Field, inputClass } from '@/components/ui';
import { buildQuery } from '@/lib/format';
import { destroy, index, show as itemGroupShow, store, update } from '@/routes/item-groups';
import type { Paginated, SelectOption } from '@/types';

type ItemGroupRow = {
    id: number;
    name: string;
    department: string | null;
    department_id: number;
    category: string | null;
    category_id: number;
    brand: string | null;
    brand_id: number;
    available_count: number;
    used_count: number;
    total_count: number;
};

type Filters = {
    search: string;
    department_id: number | null;
    category_id: number | null;
    brand_id: number | null;
    sort: string;
    direction: string;
    per_page: number;
};

type Props = {
    itemGroups: Paginated<ItemGroupRow>;
    filters: Filters;
    options: {
        departments: SelectOption[];
        categories: SelectOption[];
        brands: SelectOption[];
    };
    canManage: boolean;
};

type FormData = {
    name: string;
    department_id: string;
    category_id: string;
    brand_id: string;
};

export default function ItemGroupsIndex({ itemGroups, filters, options, canManage }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<ItemGroupRow | null>(null);
    const [deleting, setDeleting] = useState<ItemGroupRow | null>(null);
    const [deleteProcessing, setDeleteProcessing] = useState(false);

    const form = useForm<FormData>({
        name: '',
        department_id: '',
        category_id: '',
        brand_id: '',
    });

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            buildQuery({ ...filters, [key]: value === '' || value === null ? undefined : value }),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.setData({ name: '', department_id: '', category_id: '', brand_id: '' });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (row: ItemGroupRow) => {
        setEditing(row);
        form.setData({
            name: row.name,
            department_id: String(row.department_id),
            category_id: String(row.category_id),
            brand_id: String(row.brand_id),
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

    const columns: Column<ItemGroupRow>[] = [
        { key: 'name', label: 'Nama Barang', sortable: true, render: (row) => <span className="font-medium text-slate-800">{row.name}</span> },
        { key: 'department', label: 'Departemen', render: (row) => row.department ?? '-' },
        { key: 'category', label: 'Kategori', render: (row) => row.category ?? '-' },
        { key: 'brand', label: 'Merk / Vendor', render: (row) => row.brand ?? '-' },
        {
            key: 'available_count',
            label: 'Available',
            sortable: true,
            render: (row) => <Badge className="border-blue-200 bg-blue-50 text-blue-700">{row.available_count}</Badge>,
        },
        {
            key: 'used_count',
            label: 'Used',
            sortable: true,
            render: (row) => <Badge className="border-amber-200 bg-amber-50 text-amber-700">{row.used_count}</Badge>,
        },
        {
            key: 'actions',
            label: 'Action',
            render: (row) => (
                <div className="flex flex-wrap items-center gap-1.5">
                    <Link
                        href={itemGroupShow(row.id).url}
                        className="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50"
                    >
                        Detail
                    </Link>
                    {canManage && (
                        <>
                            <Button variant="primary" className="px-2.5 py-1 text-xs" onClick={() => openEdit(row)}>
                                Edit
                            </Button>
                            <Button variant="danger" className="px-2.5 py-1 text-xs" onClick={() => setDeleting(row)}>
                                Hapus
                            </Button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout
            title="Item Group"
            breadcrumb={['Item Group']}
            actions={
                canManage ? (
                    <Button onClick={openCreate}>
                        <span className="text-base leading-none">+</span> Tambah Item Group
                    </Button>
                ) : undefined
            }
        >
            <DataTable
                columns={columns}
                paginator={itemGroups}
                filters={{ ...filters }}
                url={index().url}
                searchPlaceholder="Cari nama item group..."
                extraFilters={
                    <>
                        <FilterSelect
                            ariaLabel="Filter departemen"
                            placeholder="Semua Departemen"
                            value={filters.department_id ? String(filters.department_id) : ''}
                            onChange={(value) => applyFilter('department_id', value)}
                            options={options.departments.map((item) => ({ value: String(item.id), label: item.name }))}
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
                    </>
                }
            />

            <FormModal
                open={modalOpen}
                title={editing ? 'Edit Item Group' : 'Tambah Item Group'}
                onClose={() => setModalOpen(false)}
                onSubmit={submit}
                processing={form.processing}
            >
                <Field label="Nama Barang / Item Group" required error={form.errors.name}>
                    <input
                        className={inputClass}
                        value={form.data.name}
                        onChange={(event) => form.setData('name', event.target.value)}
                        placeholder="Contoh: Laptop Lenovo ThinkPad E14"
                    />
                </Field>
                <Field label="Departemen" required error={form.errors.department_id}>
                    <select className={inputClass} value={form.data.department_id} onChange={(event) => form.setData('department_id', event.target.value)}>
                        <option value="">Pilih departemen</option>
                        {options.departments.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Kategori" required error={form.errors.category_id}>
                    <select className={inputClass} value={form.data.category_id} onChange={(event) => form.setData('category_id', event.target.value)}>
                        <option value="">Pilih kategori</option>
                        {options.categories.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Merk / Brand" required error={form.errors.brand_id}>
                    <select className={inputClass} value={form.data.brand_id} onChange={(event) => form.setData('brand_id', event.target.value)}>
                        <option value="">Pilih merk</option>
                        {options.brands.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name}
                            </option>
                        ))}
                    </select>
                </Field>
            </FormModal>

            <ConfirmDialog
                open={deleting !== null}
                title="Hapus Item Group"
                message={
                    <span>
                        Yakin ingin menghapus item group <strong>{deleting?.name}</strong>? Item group yang masih memiliki unit tidak dapat dihapus.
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
