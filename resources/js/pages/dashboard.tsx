import { Link } from '@inertiajs/react';
import AppLayout from '@/components/app-layout';
import { Badge, Card } from '@/components/ui';
import { statusClass } from '@/lib/format';
import { index as mutationsIndex } from '@/routes/mutations';
import { index as realizationIndex } from '@/routes/maintenance/realization';

type ChartRow = { name: string; total: number };

type Props = {
    stats: {
        total: number;
        available: number;
        used: number;
        repair: number;
        damaged: number;
    };
    byCategory: ChartRow[];
    byAffiliation: ChartRow[];
    maintenance: {
        year: number;
        quarter: number;
        total: number;
        done: number;
        percentage: number;
        late: {
            id: number;
            employee: string | null;
            location: string | null;
            item: string | null;
            planned_date: string;
            status: string;
            status_label: string;
        }[];
    };
    recentMutations: {
        transaction_no: string;
        type_label: string | null;
        employee: string | null;
        affiliation: string | null;
        date: string | null;
        items: string[];
    }[];
};

const cards = [
    { key: 'total', label: 'Total Aset', color: 'bg-slate-600', icon: '📦' },
    { key: 'available', label: 'Available', color: 'bg-blue-600', icon: '✅' },
    { key: 'used', label: 'Used', color: 'bg-amber-500', icon: '👤' },
    { key: 'repair', label: 'Dalam Perbaikan', color: 'bg-purple-600', icon: '🛠️' },
    { key: 'damaged', label: 'Rusak', color: 'bg-red-600', icon: '⚠️' },
] as const;

function BarChart({ title, rows, color }: { title: string; rows: ChartRow[]; color: string }) {
    const max = Math.max(1, ...rows.map((row) => row.total));

    return (
        <Card className="p-4">
            <h2 className="mb-4 text-base font-semibold text-slate-800">{title}</h2>
            {rows.length === 0 ? (
                <p className="py-8 text-center text-sm text-slate-400">Belum ada data.</p>
            ) : (
                <div className="space-y-3">
                    {rows.map((row) => (
                        <div key={row.name}>
                            <div className="mb-1 flex items-center justify-between text-sm">
                                <span className="truncate text-slate-600">{row.name}</span>
                                <span className="font-semibold text-slate-800">{row.total.toLocaleString('id-ID')}</span>
                            </div>
                            <div className="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div className={`h-full rounded-full ${color}`} style={{ width: `${Math.max(4, (row.total / max) * 100)}%` }} />
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </Card>
    );
}

export default function Dashboard({ stats, byCategory, byAffiliation, maintenance, recentMutations }: Props) {
    return (
        <AppLayout title="Dashboard">
            <div className="space-y-5">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                    {cards.map((card) => (
                        <Card key={card.key} className="flex items-center justify-between p-4">
                            <div>
                                <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">{card.label}</p>
                                <p className="mt-1 text-2xl font-bold text-slate-800">{stats[card.key].toLocaleString('id-ID')}</p>
                            </div>
                            <span className={`flex h-10 w-10 items-center justify-center rounded-xl text-lg ${card.color} bg-opacity-10`}>
                                {card.icon}
                            </span>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <BarChart title="Aset per Kategori" rows={byCategory} color="bg-blue-500" />
                    <BarChart title="Aset per Afiliasi" rows={byAffiliation} color="bg-emerald-500" />
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="p-4 lg:col-span-1">
                        <div className="mb-3 flex items-start justify-between">
                            <div>
                                <h2 className="text-base font-semibold text-slate-800">Progres Maintenance</h2>
                                <p className="text-xs text-slate-500">
                                    Tahun {maintenance.year} · Triwulan {maintenance.quarter} (Q{maintenance.quarter})
                                </p>
                            </div>
                            <Link href={realizationIndex().url} className="text-xs font-medium text-blue-600 hover:underline">
                                Lihat Report
                            </Link>
                        </div>
                        <p className="text-3xl font-bold text-slate-800">
                            {maintenance.percentage.toFixed(1)}
                            <span className="text-base font-medium text-slate-400">%</span>
                        </p>
                        <div className="mt-3 h-3 w-full overflow-hidden rounded-full bg-slate-100">
                            <div className="h-full rounded-full bg-emerald-500" style={{ width: `${Math.min(100, maintenance.percentage)}%` }} />
                        </div>
                        <div className="mt-3 flex justify-between text-sm text-slate-600">
                            <span>
                                Selesai: <strong>{maintenance.done}</strong>
                            </span>
                            <span>
                                Terjadwal: <strong>{maintenance.total}</strong>
                            </span>
                        </div>
                        <div className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                            Terlambat: <strong>{maintenance.late.length}</strong> jadwal
                        </div>
                    </Card>

                    <Card className="overflow-hidden lg:col-span-2">
                        <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <h2 className="text-base font-semibold text-slate-800">Jadwal Maintenance Terlambat</h2>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-slate-50 text-xs text-slate-500 uppercase">
                                    <tr>
                                        <th className="px-4 py-2.5">Pengguna</th>
                                        <th className="px-4 py-2.5">Lokasi</th>
                                        <th className="px-4 py-2.5">Aset</th>
                                        <th className="px-4 py-2.5">Tanggal Rencana</th>
                                        <th className="px-4 py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {maintenance.late.length === 0 ? (
                                        <tr>
                                            <td colSpan={5} className="px-4 py-8 text-center text-slate-400">
                                                Tidak ada jadwal yang terlambat.
                                            </td>
                                        </tr>
                                    ) : (
                                        maintenance.late.map((schedule) => (
                                            <tr key={schedule.id}>
                                                <td className="px-4 py-2.5 font-medium text-slate-700">{schedule.employee ?? '-'}</td>
                                                <td className="px-4 py-2.5 text-slate-600">{schedule.location ?? '-'}</td>
                                                <td className="px-4 py-2.5 text-slate-600">{schedule.item ?? '-'}</td>
                                                <td className="px-4 py-2.5 text-slate-600">{schedule.planned_date}</td>
                                                <td className="px-4 py-2.5">
                                                    <Badge className={statusClass(schedule.status_label)}>{schedule.status_label}</Badge>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </Card>
                </div>

                <Card className="overflow-hidden">
                    <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <h2 className="text-base font-semibold text-slate-800">10 Mutasi Terakhir</h2>
                        <Link href={mutationsIndex().url} className="text-xs font-medium text-blue-600 hover:underline">
                            Lihat Semua
                        </Link>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-500 uppercase">
                                <tr>
                                    <th className="px-4 py-2.5">No. Transaksi</th>
                                    <th className="px-4 py-2.5">Jenis</th>
                                    <th className="px-4 py-2.5">Pengguna</th>
                                    <th className="px-4 py-2.5">Afiliasi</th>
                                    <th className="px-4 py-2.5">Item</th>
                                    <th className="px-4 py-2.5">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {recentMutations.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-8 text-center text-slate-400">
                                            Belum ada mutasi.
                                        </td>
                                    </tr>
                                ) : (
                                    recentMutations.map((mutation) => (
                                        <tr key={mutation.transaction_no}>
                                            <td className="px-4 py-2.5 font-mono text-xs font-semibold text-slate-700">{mutation.transaction_no}</td>
                                            <td className="px-4 py-2.5 text-slate-600">{mutation.type_label ?? '-'}</td>
                                            <td className="px-4 py-2.5 font-medium text-slate-700">{mutation.employee ?? '-'}</td>
                                            <td className="px-4 py-2.5 text-slate-600">{mutation.affiliation ?? '-'}</td>
                                            <td className="max-w-md px-4 py-2.5 text-xs text-slate-600">
                                                <ul className="list-inside list-disc space-y-0.5">
                                                    {mutation.items.map((item) => (
                                                        <li key={item}>{item}</li>
                                                    ))}
                                                </ul>
                                            </td>
                                            <td className="px-4 py-2.5 whitespace-nowrap text-slate-600">{mutation.date ?? '-'}</td>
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
