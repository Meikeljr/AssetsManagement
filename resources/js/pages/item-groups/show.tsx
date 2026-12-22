import { Link } from '@inertiajs/react';
import AppLayout from '@/components/app-layout';
import { Badge, ButtonLink, Card } from '@/components/ui';
import { statusClass } from '@/lib/format';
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
                <ButtonLink href={index().url} variant="secondary">Kembali</ButtonLink>
            }
        >
            <div className="space-y-4">
                <Card className="p-5">
                    <h2 className="text-xl font-bold text-slate-800">{itemGroup.name}</h2>
                    <div className="mt-4 grid gap-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Departemen</p>
                            <p className="mt-1 font-medium text-slate-800">{itemGroup.department ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Kategori</p>
                            <p className="mt-1 font-medium text-slate-800">{itemGroup.category ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Merk / Brand</p>
                            <p className="mt-1 font-medium text-slate-800">{itemGroup.brand ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Available</p>
                            <p className="mt-1 font-bold text-blue-600">{itemGroup.available_count}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Used</p>
                            <p className="mt-1 font-bold text-amber-600">{itemGroup.used_count}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Total Unit</p>
                            <p className="mt-1 font-bold text-slate-800">{itemGroup.total_count}</p>
                        </div>
                    </div>
                </Card>

                <Card className="overflow-hidden">
                    <div className="border-b border-slate-100 px-4 py-3">
                        <h3 className="font-semibold text-slate-800">Daftar Unit ({items.length})</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[800px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-600 uppercase">
                                <tr>
                                    <th className="px-3 py-3">No</th>
                                    <th className="px-3 py-3">Kode Item</th>
                                    <th className="px-3 py-3">Item</th>
                                    <th className="px-3 py-3">Tanggal Pembelian</th>
                                    <th className="px-3 py-3">Warna</th>
                                    <th className="px-3 py-3">Vendor</th>
                                    <th className="px-3 py-3">Kualitas</th>
                                    <th className="px-3 py-3">Status</th>
                                    <th className="px-3 py-3">Pemegang</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {items.length === 0 ? (
                                    <tr>
                                        <td colSpan={9} className="px-4 py-8 text-center text-slate-400">
                                            Belum ada unit pada item group ini.
                                        </td>
                                    </tr>
                                ) : (
                                    items.map((item, idx) => (
                                        <tr key={item.id} className="hover:bg-slate-50">
                                            <td className="px-3 py-3 text-slate-500">{idx + 1}</td>
                                            <td className="px-3 py-3">
                                                <Link href={itemShow(item.id).url} className="font-mono text-xs font-semibold text-blue-600 hover:underline">
                                                    {item.code}
                                                </Link>
                                            </td>
                                            <td className="px-3 py-3 font-medium text-slate-700">{item.name}</td>
                                            <td className="px-3 py-3 text-slate-600">{item.purchase_date}</td>
                                            <td className="px-3 py-3 text-slate-600">{item.color ?? '-'}</td>
                                            <td className="px-3 py-3 text-slate-600">{item.vendor ?? '-'}</td>
                                            <td className="px-3 py-3 text-slate-600">{item.quality}</td>
                                            <td className="px-3 py-3">
                                                <Badge className={statusClass(item.status)}>{item.status}</Badge>
                                            </td>
                                            <td className="px-3 py-3 text-slate-600">{item.holder ?? '-'}</td>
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
