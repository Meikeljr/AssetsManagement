import { Link } from '@inertiajs/react';
import AppLayout from '@/components/app-layout';
import { Badge, ButtonLink, Card } from '@/components/ui';
import { formatRupiah, statusClass } from '@/lib/format';
import { index } from '@/routes/items';
import { show as itemGroupShow } from '@/routes/item-groups';

type Props = {
    item: {
        id: number;
        code: string;
        name: string;
        item_group: string | null;
        item_group_id: number | null;
        department: string | null;
        category: string | null;
        brand: string | null;
        vendor: string | null;
        color: string | null;
        purchase_date: string;
        specification: string;
        price: number | null;
        quality: string;
        status: string;
        status_label: string;
        status_class: string;
        holder: string | null;
        holder_affiliation: string | null;
        disposed_at: string | null;
        disposal_reason: string | null;
        qr_generated_at: string | null;
    };
    mutations: {
        id: number;
        transaction_no: string;
        type: string;
        type_label: string;
        mutation_date: string;
        employee: string | null;
        from_employee: string | null;
        affiliation: string | null;
        notes: string | null;
        cancelled: boolean;
    }[];
    maintenances: {
        id: number;
        year: number;
        quarter: number;
        planned_date: string;
        status: string;
        status_label: string;
        technician: string | null;
        submitted_at: string | null;
    }[];
    canManage: boolean;
};

export default function ItemShow({ item, mutations, maintenances }: Props) {
    return (
        <AppLayout
            title="Detail Item"
            breadcrumb={['Transaksi Item', 'Penambahan Item', item.code]}
            actions={
                <ButtonLink href={index().url} variant="secondary">Kembali</ButtonLink>
            }
        >
            <div className="space-y-4">
                <Card className="p-5">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p className="font-mono text-sm text-slate-500">{item.code}</p>
                            <h2 className="text-xl font-bold text-slate-800">{item.name}</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                {item.item_group ? (
                                    <Link href={itemGroupShow(item.item_group_id ?? 0).url} className="hover:text-blue-600">
                                        {item.item_group}
                                    </Link>
                                ) : (
                                    '-'
                                )}
                                {' · '}
                                {item.department ?? '-'} · {item.category ?? '-'} · {item.brand ?? '-'}
                            </p>
                        </div>
                        <div className="flex flex-col items-end gap-1.5">
                            <Badge className={item.status_class}>{item.status_label}</Badge>
                            <Badge className={item.quality === 'Baik' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700'}>
                                Kualitas: {item.quality}
                            </Badge>
                        </div>
                    </div>

                    <div className="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Tanggal Pembelian</p>
                            <p className="mt-1 font-medium text-slate-800">{item.purchase_date}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Warna</p>
                            <p className="mt-1 font-medium text-slate-800">{item.color ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Vendor</p>
                            <p className="mt-1 font-medium text-slate-800">{item.vendor ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Harga</p>
                            <p className="mt-1 font-medium text-slate-800">{formatRupiah(item.price)}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Pemegang Saat Ini</p>
                            <p className="mt-1 font-medium text-slate-800">{item.holder ?? '-'}</p>
                            {item.holder_affiliation && <p className="text-xs text-slate-500">{item.holder_affiliation}</p>}
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">QR Code</p>
                            <p className="mt-1 font-medium text-slate-800">{item.qr_generated_at ? `Dibuat ${item.qr_generated_at}` : 'Belum dibuat'}</p>
                        </div>
                        {item.disposed_at && (
                            <div>
                                <p className="text-xs text-slate-500 uppercase">Tanggal Pemusnahan</p>
                                <p className="mt-1 font-medium text-red-600">{item.disposed_at}</p>
                            </div>
                        )}
                        {item.disposal_reason && (
                            <div className="sm:col-span-2">
                                <p className="text-xs text-slate-500 uppercase">Alasan Pemusnahan</p>
                                <p className="mt-1 text-slate-700">{item.disposal_reason}</p>
                            </div>
                        )}
                        <div className="sm:col-span-2 lg:col-span-4">
                            <p className="text-xs text-slate-500 uppercase">Spesifikasi</p>
                            <p className="mt-1 whitespace-pre-line text-slate-700">{item.specification}</p>
                        </div>
                    </div>
                </Card>

                <Card className="overflow-hidden">
                    <div className="border-b border-slate-100 px-4 py-3">
                        <h3 className="font-semibold text-slate-800">Riwayat Mutasi</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-600 uppercase">
                                <tr>
                                    <th className="px-3 py-3">Tanggal</th>
                                    <th className="px-3 py-3">No. Transaksi</th>
                                    <th className="px-3 py-3">Jenis</th>
                                    <th className="px-3 py-3">Pengguna</th>
                                    <th className="px-3 py-3">Dari Pengguna</th>
                                    <th className="px-3 py-3">Afiliasi</th>
                                    <th className="px-3 py-3">Catatan</th>
                                    <th className="px-3 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {mutations.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-8 text-center text-slate-400">
                                            Belum ada riwayat mutasi.
                                        </td>
                                    </tr>
                                ) : (
                                    mutations.map((mutation) => (
                                        <tr key={mutation.id}>
                                            <td className="px-3 py-3 whitespace-nowrap text-slate-600">{mutation.mutation_date}</td>
                                            <td className="px-3 py-3 font-mono text-xs text-slate-600">{mutation.transaction_no}</td>
                                            <td className="px-3 py-3 text-slate-700">{mutation.type_label}</td>
                                            <td className="px-3 py-3 text-slate-700">{mutation.employee ?? '-'}</td>
                                            <td className="px-3 py-3 text-slate-600">{mutation.from_employee ?? '-'}</td>
                                            <td className="px-3 py-3 text-slate-600">{mutation.affiliation ?? '-'}</td>
                                            <td className="max-w-xs px-3 py-3 text-slate-600">{mutation.notes ?? '-'}</td>
                                            <td className="px-3 py-3">
                                                {mutation.cancelled ? (
                                                    <Badge className="border-red-200 bg-red-50 text-red-700">Dibatalkan</Badge>
                                                ) : (
                                                    <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">Tercatat</Badge>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card className="overflow-hidden">
                    <div className="border-b border-slate-100 px-4 py-3">
                        <h3 className="font-semibold text-slate-800">Riwayat Maintenance</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-600 uppercase">
                                <tr>
                                    <th className="px-3 py-3">Periode</th>
                                    <th className="px-3 py-3">Tanggal Rencana</th>
                                    <th className="px-3 py-3">Teknisi</th>
                                    <th className="px-3 py-3">Status</th>
                                    <th className="px-3 py-3">Disubmit</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {maintenances.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                            Belum ada jadwal maintenance.
                                        </td>
                                    </tr>
                                ) : (
                                    maintenances.map((schedule) => (
                                        <tr key={schedule.id}>
                                            <td className="px-3 py-3 text-slate-700">
                                                {schedule.year} · Q{schedule.quarter}
                                            </td>
                                            <td className="px-3 py-3 text-slate-600">{schedule.planned_date}</td>
                                            <td className="px-3 py-3 text-slate-600">{schedule.technician ?? '-'}</td>
                                            <td className="px-3 py-3">
                                                <Badge className={statusClass(schedule.status_label)}>{schedule.status_label}</Badge>
                                            </td>
                                            <td className="px-3 py-3 text-slate-600">{schedule.submitted_at ?? '-'}</td>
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
