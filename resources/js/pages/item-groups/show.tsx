import { Link } from '@inertiajs/react';
import AppLayout from '@/components/app-layout';
import { Badge, ButtonLink, Card } from '@/components/ui';
import { qualityClass, statusClass } from '@/lib/format';
import { index } from '@/routes/item-groups';
import { show as itemShow } from '@/routes/items';

type Props = {
    itemGroup: {
        id: number;
        name: string;
        department: string | null;
        category: string | null;
        brand: string | null;
        available_count: number;
        used_count: number;
        total_count: number;
    };
    items: {
        id: number;
        code: string;
        name: string;
        purchase_date: string;
        color: string | null;
        vendor: string | null;
        quality: string;
        status: string;
        status_class: string;
        holder: string | null;
    }[];
    canManage: boolean;
};

export default function ItemGroupShow({ itemGroup, items }: Props) {
    return (
        <AppLayout
            title="Detail Item Group"
            breadcrumb={['Item Group', itemGroup.name]}
            actions={
                <ButtonLink href={index().url} variant="secondary">
                    Kembali
                </ButtonLink>
            }
        >
            <div className="space-y-4">
                <Card className="p-5 sm:p-6">
                    <h2 className="text-xl font-semibold text-ink-950">{itemGroup.name}</h2>
                    <dl className="mt-4 grid gap-px overflow-hidden rounded-md border border-ink-200 bg-ink-200 sm:grid-cols-2 lg:grid-cols-6">
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Departemen</dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {itemGroup.department ?? '-'}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Kategori</dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {itemGroup.category ?? '-'}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Merk / Brand</dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {itemGroup.brand ?? '-'}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Available</dt>
                            <dd className="numeric mt-1 font-semibold text-moss-700">
                                {itemGroup.available_count}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Used</dt>
                            <dd className="numeric mt-1 font-semibold text-ember-700">
                                {itemGroup.used_count}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Total unit</dt>
                            <dd className="numeric mt-1 font-semibold text-ink-950">
                                {itemGroup.total_count}
                            </dd>
                        </div>
                    </dl>
                </Card>

                <Card className="overflow-hidden">
                    <div className="border-b border-ink-200 px-5 py-4">
                        <h3 className="font-semibold text-ink-950">
                            Daftar unit ({items.length})
                        </h3>
                    </div>
                    <div
                        role="region"
                        aria-label="Tabel unit item group"
                        tabIndex={0}
                        className="overflow-x-auto focus-visible:outline-offset-[-2px]"
                    >
                        <table className="w-full min-w-[800px] text-left text-sm">
                            <thead className="bg-paper-50 text-xs text-ink-700">
                                <tr>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        No
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Kode item
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Item
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Tanggal pembelian
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Warna
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Vendor
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Kualitas
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Status
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Pemegang
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-ink-100">
                                {items.length === 0 ? (
                                    <tr>
                                        <td colSpan={9} className="px-4 py-8 text-sm text-ink-600">
                                            Belum ada unit pada item group ini.
                                        </td>
                                    </tr>
                                ) : (
                                    items.map((item, index) => (
                                        <tr key={item.id} className="align-top hover:bg-paper-50">
                                            <td className="numeric px-3 py-3 text-ink-600">
                                                {index + 1}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Link
                                                    href={itemShow(item.id).url}
                                                    className="code-tag transition-colors hover:border-ember-300 hover:text-ember-800"
                                                >
                                                    {item.code}
                                                </Link>
                                            </td>
                                            <td className="px-3 py-3 font-medium text-ink-900">
                                                {item.name}
                                            </td>
                                            <td className="px-3 py-3 whitespace-nowrap text-ink-700">
                                                {item.purchase_date}
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {item.color ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {item.vendor ?? '-'}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge className={qualityClass(item.quality)}>
                                                    {item.quality}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge className={statusClass(item.status)}>
                                                    {item.status}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {item.holder ?? '-'}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </AppLayout>
    );
}
