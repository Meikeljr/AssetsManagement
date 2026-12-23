import { Link } from '@inertiajs/react';
import AppLayout from '@/components/app-layout';
import { Badge, ButtonLink, Card } from '@/components/ui';
import { formatRupiah, qualityClass, statusClass } from '@/lib/format';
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
                <ButtonLink href={index().url} variant="secondary">
                    Kembali
                </ButtonLink>
            }
        >
            <div className="space-y-4">
                <Card className="p-5 sm:p-6">
                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div className="min-w-0">
                            <span className="code-tag">{item.code}</span>
                            <h2 className="mt-2 text-xl font-semibold text-ink-950">
                                {item.name}
                            </h2>
                            <p className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-600">
                                {item.item_group ? (
                                    item.item_group_id ? (
                                        <Link
                                            href={itemGroupShow(item.item_group_id).url}
                                            className="rounded-sm font-medium text-ember-700 underline-offset-4 hover:underline"
                                        >
                                            {item.item_group}
                                        </Link>
                                    ) : (
                                        item.item_group
                                    )
                                ) : (
                                    '-'
                                )}
                                <span aria-hidden="true">/</span>
                                <span>{item.department ?? '-'}</span>
                                <span aria-hidden="true">/</span>
                                <span>{item.category ?? '-'}</span>
                                <span aria-hidden="true">/</span>
                                <span>{item.brand ?? '-'}</span>
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge className={statusClass(item.status)}>{item.status_label}</Badge>
                            <Badge className={qualityClass(item.quality)}>
                                Kualitas: {item.quality}
                            </Badge>
                        </div>
                    </div>

                    <dl className="mt-6 grid gap-px overflow-hidden rounded-md border border-ink-200 bg-ink-200 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">
                                Tanggal pembelian
                            </dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {item.purchase_date}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Warna</dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {item.color ?? '-'}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Vendor</dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {item.vendor ?? '-'}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">Harga</dt>
                            <dd className="numeric mt-1 font-medium text-ink-900">
                                {formatRupiah(item.price)}
                            </dd>
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">
                                Pemegang saat ini
                            </dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {item.holder ?? '-'}
                            </dd>
                            {item.holder_affiliation && (
                                <dd className="mt-0.5 text-xs text-ink-600">
                                    {item.holder_affiliation}
                                </dd>
                            )}
                        </div>
                        <div className="bg-white p-4">
                            <dt className="text-xs font-medium text-ink-600">QR Code</dt>
                            <dd className="mt-1 font-medium text-ink-900">
                                {item.qr_generated_at
                                    ? `Dibuat ${item.qr_generated_at}`
                                    : 'Belum dibuat'}
                            </dd>
                        </div>
                        {item.disposed_at && (
                            <div className="bg-white p-4">
                                <dt className="text-xs font-medium text-ink-600">
                                    Tanggal pemusnahan
                                </dt>
                                <dd className="mt-1 font-medium text-clay-700">
                                    {item.disposed_at}
                                </dd>
                            </div>
                        )}
                        {item.disposal_reason && (
                            <div className="bg-white p-4 sm:col-span-2 lg:col-span-3">
                                <dt className="text-xs font-medium text-ink-600">
                                    Alasan pemusnahan
                                </dt>
                                <dd className="mt-1 text-ink-800">{item.disposal_reason}</dd>
                            </div>
                        )}
                        <div className="bg-white p-4 sm:col-span-2 lg:col-span-4">
                            <dt className="text-xs font-medium text-ink-600">Spesifikasi</dt>
                            <dd className="mt-1 whitespace-pre-line text-ink-800">
                                {item.specification}
                            </dd>
                        </div>
                    </dl>
                </Card>

                <Card className="overflow-hidden">
                    <div className="border-b border-ink-200 px-5 py-4">
                        <h3 className="font-semibold text-ink-950">Riwayat mutasi</h3>
                    </div>
                    <div
                        role="region"
                        aria-label="Tabel riwayat mutasi"
                        tabIndex={0}
                        className="overflow-x-auto focus-visible:outline-offset-[-2px]"
                    >
                        <table className="w-full min-w-[760px] text-left text-sm">
                            <thead className="bg-paper-50 text-xs text-ink-700">
                                <tr>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Tanggal
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        No. transaksi
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Jenis
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Pengguna
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Dari pengguna
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Afiliasi
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Catatan
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-ink-100">
                                {mutations.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="px-4 py-8 text-sm text-ink-600">
                                            Belum ada riwayat mutasi.
                                        </td>
                                    </tr>
                                ) : (
                                    mutations.map((mutation) => (
                                        <tr key={mutation.id} className="align-top">
                                            <td className="px-3 py-3 whitespace-nowrap text-ink-700">
                                                {mutation.mutation_date}
                                            </td>
                                            <td className="px-3 py-3">
                                                <span className="code-tag">
                                                    {mutation.transaction_no}
                                                </span>
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {mutation.type_label}
                                            </td>
                                            <td className="px-3 py-3 font-medium text-ink-800">
                                                {mutation.employee ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {mutation.from_employee ?? '-'}
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {mutation.affiliation ?? '-'}
                                            </td>
                                            <td className="max-w-xs px-3 py-3 text-ink-700">
                                                {mutation.notes ?? '-'}
                                            </td>
                                            <td className="px-3 py-3">
                                                {mutation.cancelled ? (
                                                    <Badge className="border-clay-200 bg-clay-50 text-clay-800">
                                                        Dibatalkan
                                                    </Badge>
                                                ) : (
                                                    <Badge className="border-moss-200 bg-moss-50 text-moss-800">
                                                        Tercatat
                                                    </Badge>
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
                    <div className="border-b border-ink-200 px-5 py-4">
                        <h3 className="font-semibold text-ink-950">Riwayat maintenance</h3>
                    </div>
                    <div
                        role="region"
                        aria-label="Tabel riwayat maintenance"
                        tabIndex={0}
                        className="overflow-x-auto focus-visible:outline-offset-[-2px]"
                    >
                        <table className="w-full min-w-[640px] text-left text-sm">
                            <thead className="bg-paper-50 text-xs text-ink-700">
                                <tr>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Periode
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Tanggal rencana
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Teknisi
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Status
                                    </th>
                                    <th scope="col" className="border-b border-ink-200 px-3 py-3 font-semibold">
                                        Disubmit
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-ink-100">
                                {maintenances.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="px-4 py-8 text-sm text-ink-600">
                                            Belum ada jadwal maintenance.
                                        </td>
                                    </tr>
                                ) : (
                                    maintenances.map((schedule) => (
                                        <tr key={schedule.id} className="align-top">
                                            <td className="px-3 py-3 text-ink-800">
                                                {schedule.year}, Q{schedule.quarter}
                                            </td>
                                            <td className="px-3 py-3 whitespace-nowrap text-ink-700">
                                                {schedule.planned_date}
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {schedule.technician ?? '-'}
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge className={statusClass(schedule.status_label)}>
                                                    {schedule.status_label}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3 text-ink-700">
                                                {schedule.submitted_at ?? '-'}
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
