import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { FormModal } from '@/components/modal';
import { Alert, Badge, Button, Field, inputClass } from '@/components/ui';
import { statusClass } from '@/lib/format';
import { index, store } from '@/routes/maintenance/schedules';

type Cell = {
    status: string;
    label: string;
} | null;

type Row = {
    id: number | null;
    name: string;
    department: string | null;
    location: string | null;
    cells: Cell[];
};

type Filters = {
    year: number;
    quarter: number;
    location_id: number | null;
};

type Props = {
    rows: Row[];
    months: string[];
    filters: Filters;
    options: {
        years: number[];
        locations: {
            id: number;
            code: string;
            name: string;
            is_active: boolean;
        }[];
        technicians: { id: number; username: string; email: string }[];
    };
    canManage: boolean;
};

type GenerateFormData = {
    year: string;
    quarter: string;
    location_id: string;
    technician_id: string;
};

export default function MaintenanceSchedules({
    rows,
    months,
    filters,
    options,
    canManage,
}: Props) {
    const [generateOpen, setGenerateOpen] = useState(false);

    const generateForm = useForm<GenerateFormData>({
        year: String(filters.year),
        quarter: String(filters.quarter),
        location_id: filters.location_id ? String(filters.location_id) : '',
        technician_id: '',
    });

    const applyFilter = (key: keyof Filters, value: string | number | null) => {
        router.get(
            index().url,
            {
                year: key === 'year' ? value || undefined : filters.year,
                quarter:
                    key === 'quarter' ? value || undefined : filters.quarter,
                location_id:
                    key === 'location_id'
                        ? value || undefined
                        : filters.location_id || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const openGenerate = () => {
        generateForm.setData({
            year: String(filters.year),
            quarter: String(filters.quarter),
            location_id: filters.location_id ? String(filters.location_id) : '',
            technician_id: '',
        });
        generateForm.clearErrors();
        setGenerateOpen(true);
    };

    const submitGenerate = () => {
        generateForm.post(store().url, {
            preserveScroll: true,
            onSuccess: () => setGenerateOpen(false),
        });
    };

    return (
        <AppLayout
            title="Jadwal Maintenance"
            breadcrumb={['Maintenance']}
            actions={
                canManage ? (
                    <Button onClick={openGenerate}>
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            className="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Generate Jadwal
                    </Button>
                ) : undefined
            }
        >
            <section className="overflow-hidden rounded-lg border border-ink-200 bg-white">
                <div className="flex flex-wrap items-end gap-3 border-b border-ink-200 p-3">
                    <Field label="Tahun" className="min-w-28">
                        <select
                            className={inputClass}
                            value={String(filters.year)}
                            onChange={(event) =>
                                applyFilter('year', event.target.value)
                            }
                        >
                            {options.years.map((year) => (
                                <option key={year} value={String(year)}>
                                    {year}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Triwulan" className="min-w-40">
                        <select
                            className={inputClass}
                            value={String(filters.quarter)}
                            onChange={(event) =>
                                applyFilter('quarter', event.target.value)
                            }
                        >
                            <option value="1">Q1 (Jan - Mar)</option>
                            <option value="2">Q2 (Apr - Jun)</option>
                            <option value="3">Q3 (Jul - Sep)</option>
                            <option value="4">Q4 (Okt - Des)</option>
                        </select>
                    </Field>
                    <Field label="Lokasi" className="min-w-52">
                        <select
                            className={inputClass}
                            value={
                                filters.location_id
                                    ? String(filters.location_id)
                                    : ''
                            }
                            onChange={(event) =>
                                applyFilter('location_id', event.target.value)
                            }
                        >
                            <option value="">Semua Lokasi</option>
                            {options.locations.map((location) => (
                                <option key={location.id} value={location.id}>
                                    {location.code} - {location.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full min-w-[560px] text-left text-sm">
                        <caption className="sr-only">
                            Matriks jadwal maintenance per triwulan
                        </caption>
                        <thead className="bg-paper-50 text-xs text-ink-700">
                            <tr>
                                <th
                                    scope="col"
                                    className="w-14 border-b border-ink-200 px-3 py-2.5 text-center font-semibold"
                                >
                                    No
                                </th>
                                <th
                                    scope="col"
                                    className="border-b border-ink-200 px-3 py-2.5 font-semibold"
                                >
                                    Pengguna
                                </th>
                                {months.map((month) => (
                                    <th
                                        key={month}
                                        scope="col"
                                        className="border-b border-ink-200 px-3 py-2.5 text-center font-semibold"
                                    >
                                        {month}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-ink-100">
                            {rows.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={months.length + 2}
                                        className="px-4 py-10 text-center"
                                    >
                                        <div className="mx-auto flex max-w-sm flex-col items-center gap-1">
                                            <p className="font-semibold text-ink-800">
                                                Belum ada jadwal.
                                            </p>
                                            <p className="text-sm text-ink-600">
                                                Pilih tahun, triwulan, dan lokasi,
                                                lalu Generate Jadwal untuk membuat
                                                jadwal pengguna.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row, rowIndex) => (
                                    <tr
                                        key={row.id ?? rowIndex}
                                        className="align-top even:bg-paper-50/50 hover:bg-paper-50"
                                    >
                                        <td className="numeric px-3 py-3 text-center text-ink-600">
                                            {rowIndex + 1}
                                        </td>
                                        <td className="px-3 py-3">
                                            <p className="font-medium text-ink-900">
                                                {row.name}
                                            </p>
                                            <p className="text-[11px] text-ink-600">
                                                {row.department ?? '-'}
                                            </p>
                                        </td>
                                        {row.cells.map((cell, cellIndex) => (
                                            <td
                                                key={cellIndex}
                                                className="px-3 py-3 text-center"
                                            >
                                                {cell ? (
                                                    <Badge
                                                        className={statusClass(
                                                            cell.label,
                                                        )}
                                                    >
                                                        {cell.label}
                                                    </Badge>
                                                ) : (
                                                    <span className="text-ink-400">
                                                        -
                                                    </span>
                                                )}
                                            </td>
                                        ))}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </section>

            <FormModal
                open={generateOpen}
                title="Generate Jadwal Maintenance"
                onClose={() => setGenerateOpen(false)}
                onSubmit={submitGenerate}
                processing={generateForm.processing}
                submitLabel="Generate Jadwal"
                widthClass="max-w-xl"
            >
                <Alert tone="neutral">
                    Jadwal dibuat untuk semua pengguna aktif di lokasi terpilih
                    yang sedang memegang aset, lalu disebar merata ke tiga bulan
                    dalam triwulan. Satu aset hanya memiliki satu jadwal per
                    triwulan; jadwal yang sudah ada akan dilewati.
                </Alert>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field
                        label="Tahun"
                        required
                        error={generateForm.errors.year}
                    >
                        <input
                            type="number"
                            className={inputClass}
                            value={generateForm.data.year}
                            onChange={(event) =>
                                generateForm.setData(
                                    'year',
                                    event.target.value,
                                )
                            }
                            min={2000}
                            max={2100}
                        />
                    </Field>
                    <Field
                        label="Triwulan"
                        required
                        error={generateForm.errors.quarter}
                    >
                        <select
                            className={inputClass}
                            value={generateForm.data.quarter}
                            onChange={(event) =>
                                generateForm.setData(
                                    'quarter',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="1">Q1 (Jan - Mar)</option>
                            <option value="2">Q2 (Apr - Jun)</option>
                            <option value="3">Q3 (Jul - Sep)</option>
                            <option value="4">Q4 (Okt - Des)</option>
                        </select>
                    </Field>
                    <Field
                        label="Lokasi Pengguna"
                        required
                        error={generateForm.errors.location_id}
                    >
                        <select
                            className={inputClass}
                            value={generateForm.data.location_id}
                            onChange={(event) =>
                                generateForm.setData(
                                    'location_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Pilih lokasi</option>
                            {options.locations.map((location) => (
                                <option key={location.id} value={location.id}>
                                    {location.code} - {location.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        label="Teknisi"
                        error={generateForm.errors.technician_id}
                        className="sm:col-span-2"
                    >
                        <select
                            className={inputClass}
                            value={generateForm.data.technician_id}
                            onChange={(event) =>
                                generateForm.setData(
                                    'technician_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Belum ditentukan</option>
                            {options.technicians.map((technician) => (
                                <option
                                    key={technician.id}
                                    value={technician.id}
                                >
                                    {technician.username} ({technician.email})
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>
            </FormModal>
        </AppLayout>
    );
}
