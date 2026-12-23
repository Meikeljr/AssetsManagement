import { Link } from '@inertiajs/react';
import AppLayout, { ExportButton } from '@/components/app-layout';
import { Badge, Card } from '@/components/ui';
import { statusClass } from '@/lib/format';
import { exportMethod as dashboardExport } from '@/routes/dashboard';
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

const statCells = [
    { key: 'available', label: 'Available', tone: 'text-moss-700' },
    { key: 'used', label: 'Used', tone: 'text-ember-700' },
    { key: 'repair', label: 'Dalam perbaikan', tone: 'text-ink-700' },
    { key: 'damaged', label: 'Rusak', tone: 'text-clay-700' },
] as const;

function BarChart({
    title,
    rows,
    barClassName,
}: {
    title: string;
    rows: ChartRow[];
    barClassName: string;
}) {
    const max = Math.max(1, ...rows.map((row) => row.total));

    return (
        <Card className="p-5">
            <h2 className="text-base font-semibold text-ink-950">{title}</h2>
            {rows.length === 0 ? (
                <p className="py-8 text-sm text-ink-600">Belum ada aset untuk ditampilkan.</p>
            ) : (
                <div className="mt-4 space-y-3">
                    {rows.map((row) => (
                        <div key={row.name}>
                            <div className="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                <span className="min-w-0 truncate text-ink-700" title={row.name}>
                                    {row.name}
                                </span>
                                <span className="numeric shrink-0 font-semibold text-ink-950">
                                    {row.total.toLocaleString('id-ID')}
                                </span>
                            </div>
                            <div
                                role="progressbar"
                                aria-label={`${row.name}: ${row.total} aset`}
                                aria-valuenow={row.total}
                                aria-valuemin={0}
                                aria-valuemax={max}
                                className="h-2 w-full overflow-hidden rounded-full bg-ink-100"
                            >
                                <div
                                    className={`h-full rounded-full ${barClassName}`}
                                    style={{ width: `${Math.max(4, (row.total / max) * 100)}%` }}
                                />
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </Card>
    );
}

export default function Dashboard({
    stats,
    byCategory,
    byAffiliation,
    maintenance,
    recentMutations,
}: Props) {
    return (
        <AppLayout
            title="Dashboard"
            actions={<ExportButton href={dashboardExport().url} />}
        >
            <div className="space-y-5">
                <section aria-labelledby="ringkasan-aset">
                    <h2 id="ringkasan-aset" className="sr-only">
                        Ringkasan aset
                    </h2>
                    <Card className="overflow-hidden">
                        <div className="grid lg:grid-cols-[minmax(0,1.05fr)_minmax(0,2fr)]">
                            <div className="flex flex-col justify-between bg-ink-950 p-6 text-paper-50">
                                <p className="text-sm text-paper-300">Total aset tercatat</p>
                                <p className="numeric mt-3 text-5xl leading-none font-semibold">
                                    {stats.total.toLocaleString('id-ID')}
                                </p>
                                <p className="mt-6 text-xs text-paper-300">
                                    Seluruh unit pada registri IT.
                                </p>
                            </div>
                            <div className="grid grid-cols-2 gap-px bg-ink-200 sm:grid-cols-4">
                                {statCells.map((cell) => (
                                    <div key={cell.key} className="bg-white p-5">
                                        <p className="text-sm text-ink-600">{cell.label}</p>
                                        <p
                                            className={`numeric mt-2 text-2xl font-semibold ${cell.tone}`}
                                        >
                                            {stats[cell.key].toLocaleString('id-ID')}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </Card>
                </section>

                <div className="grid gap-4 lg:grid-cols-2">
                    <BarChart
                        title="Aset per kategori"
                        rows={byCategory}
                        barClassName="bg-ember-500"
                    />
                    <BarChart
                        title="Aset per afiliasi"
                        rows={byAffiliation}
                        barClassName="bg-ink-700"
                    />
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="p-5">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h2 className="text-base font-semibold text-ink-950">
                                    Progres maintenance
                                </h2>
                                <p className="mt-1 text-xs text-ink-600">
                                    Tahun {maintenance.year}, triwulan {maintenance.quarter} (Q
                                    {maintenance.quarter})
                                </p>
                            </div>
                            <Link
                                href={realizationIndex().url}
                                className="shrink-0 rounded-sm text-xs font-semibold text-ember-700 underline-offset-4 hover:underline"
                            >
                                Lihat report
                            </Link>
                        </div>
                        <p className="numeric mt-4 text-4xl leading-none font-semibold text-ink-950">
                            {maintenance.percentage.toFixed(1)}
                            <span className="text-base font-medium text-ink-500">%</span>
                        </p>
                        <div
                            role="progressbar"
                            aria-label="Persentase realisasi maintenance"
                            aria-valuenow={Math.round(maintenance.percentage)}
                            aria-valuemin={0}
                            aria-valuemax={100}
                            className="mt-4 h-2 w-full overflow-hidden rounded-full bg-ink-100"
                        >
                            <div
                                className="h-full rounded-full bg-ember-600"
                                style={{ width: `${Math.min(100, maintenance.percentage)}%` }}
                            />
                        </div>
                        <div className="mt-4 grid grid-cols-2 gap-px overflow-hidden rounded-md border border-ink-200 bg-ink-200">
                            <div className="bg-white px-3 py-2.5">
                                <p className="text-xs text-ink-600">Selesai</p>
                                <p className="numeric mt-0.5 font-semibold text-ink-950">
                                    {maintenance.done}
                                </p>
                            </div>
                            <div className="bg-white px-3 py-2.5">
                                <p className="text-xs text-ink-600">Terjadwal</p>
                                <p className="numeric mt-0.5 font-semibold text-ink-950">
                                    {maintenance.total}
                                </p>
                            </div>
                        </div>
                        <div className="mt-3 rounded-md border border-clay-200 bg-clay-50 px-3 py-2 text-sm text-clay-800">
                            Terlambat: <strong>{maintenance.late.length}</strong> jadwal
                        </div>
                    </Card>

                    <Card className="overflow-hidden lg:col-span-2">
                        <div className="border-b border-ink-200 px-5 py-4">
                            <h2 className="text-base font-semibold text-ink-950">
                                Jadwal maintenance terlambat
                            </h2>
                        </div>
                        <div
                            role="region"
                            aria-label="Tabel jadwal maintenance terlambat"
                            tabIndex={0}
                            className="overflow-x-auto focus-visible:outline-offset-[-2px]"
                        >
                            <table className="w-full text-left text-sm">
                                <thead className="bg-paper-50 text-xs text-ink-700">
                                    <tr>
                                        <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                            Pengguna
                                        </th>
                                        <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                            Lokasi
                                        </th>
                                        <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                            Aset
                                        </th>
                                        <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                            Tanggal rencana
                                        </th>
                                        <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-ink-100">
                                    {maintenance.late.length === 0 ? (
                                        <tr>
                                            <td colSpan={5} className="px-4 py-8 text-sm text-ink-600">
                                                Tidak ada jadwal yang terlambat.
                                            </td>
                                        </tr>
                                    ) : (
                                        maintenance.late.map((schedule) => (
                                            <tr key={schedule.id} className="align-top">
                                                <td className="px-4 py-3 font-medium text-ink-800">
                                                    {schedule.employee ?? '-'}
                                                </td>
                                                <td className="px-4 py-3 text-ink-700">
                                                    {schedule.location ?? '-'}
                                                </td>
                                                <td className="px-4 py-3 text-ink-700">
                                                    {schedule.item ?? '-'}
                                                </td>
                                                <td className="px-4 py-3 whitespace-nowrap text-ink-700">
                                                    {schedule.planned_date}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <Badge className={statusClass(schedule.status_label)}>
                                                        {schedule.status_label}
                                                    </Badge>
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
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-ink-200 px-5 py-4">
                        <h2 className="text-base font-semibold text-ink-950">
                            10 mutasi terakhir
                        </h2>
                        <Link
                            href={mutationsIndex().url}
                            className="rounded-sm text-xs font-semibold text-ember-700 underline-offset-4 hover:underline"
                        >
                            Lihat semua
                        </Link>
                    </div>
                    <div
                        role="region"
                        aria-label="Tabel mutasi terakhir"
                        tabIndex={0}
                        className="overflow-x-auto focus-visible:outline-offset-[-2px]"
                    >
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="bg-paper-50 text-xs text-ink-700">
                                <tr>
                                    <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                        No. transaksi
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                        Jenis
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                        Pengguna
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                        Afiliasi
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                        Item
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-4 py-2.5 font-semibold">
                                        Tanggal
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-ink-100">
                                {recentMutations.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-8 text-sm text-ink-600">
                                            Belum ada mutasi.
                                        </td>
                                    </tr>
                                ) : (
                                    recentMutations.map((mutation) => (
                                        <tr key={mutation.transaction_no} className="align-top">
                                            <td className="px-4 py-3">
                                                <span className="code-tag">
                                                    {mutation.transaction_no}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-ink-700">
                                                {mutation.type_label ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-ink-800">
                                                {mutation.employee ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 text-ink-700">
                                                {mutation.affiliation ?? '-'}
                                            </td>
                                            <td className="max-w-md px-4 py-3 text-xs text-ink-700">
                                                <ul className="list-inside list-disc space-y-0.5">
                                                    {mutation.items.map((item) => (
                                                        <li key={item}>{item}</li>
                                                    ))}
                                                </ul>
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap text-ink-700">
                                                {mutation.date ?? '-'}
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
