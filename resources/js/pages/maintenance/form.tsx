import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '@/components/app-layout';
import { FormModal } from '@/components/modal';
import { Badge, Button, ButtonLink, Card, Field, inputClass } from '@/components/ui';
import { statusClass } from '@/lib/format';
import { list as maintenanceListRoute } from '@/routes/maintenance';
import { index as schedulesIndex } from '@/routes/maintenance/schedules';
import { reopen, save, submit as submitRecord } from '@/routes/maintenance/records';

type CheckEntry = { result: string; note: string };

type ScheduleInfo = {
    id: number;
    employee: { name: string | null; nik: string | null };
    location: string | null;
    department: string | null;
    item: { name: string | null; code: string | null; item_group: string | null };
    planned_date: string;
    year: number;
    quarter: number;
    technician_id: number | null;
    status: string;
    status_label: string;
};

type RecordInfo = {
    id: number;
    ip_address: string | null;
    os: string | null;
    record_date: string | null;
    scanner_app: string | null;
    found: number | null;
    removed: number | null;
    issues: string | null;
    action: string | null;
    notes: string | null;
    user_consent: boolean;
    submitted_at: string | null;
    submitted_at_formatted: string | null;
    submitted_by: string | null;
    unlock_reason: string | null;
};

type Props = {
    schedule: ScheduleInfo | null;
    record: RecordInfo | null;
    checks: { hardware: Record<string, CheckEntry>; os_prep: Record<string, CheckEntry> } | null;
    options: {
        technicians: { id: number; username: string; email: string }[];
    };
    checklist: {
        hardware: Record<string, string>;
        os_prep: Record<string, string>;
        hardware_results: string[];
        os_results: string[];
    };
    canFill: boolean;
    isAdmin: boolean;
    today: string;
};

type FormData = {
    schedule_id: string;
    ip_address: string;
    os: string;
    record_date: string;
    technician_id: string;
    scanner_app: string;
    found: string;
    removed: string;
    issues: string;
    action: string;
    notes: string;
    user_consent: boolean;
    checks: {
        hardware: Record<string, CheckEntry>;
        os_prep: Record<string, CheckEntry>;
    };
};

const CONSENT_KEYS = ['browser_history', 'internet_files', 'remove_software'];

function dottedError(errors: Record<string, unknown>, path: string): string | undefined {
    if (typeof errors[path] === 'string') {
        return errors[path];
    }
    let current: unknown = errors;
    for (const part of path.split('.')) {
        if (current !== null && typeof current === 'object' && part in (current as Record<string, unknown>)) {
            current = (current as Record<string, unknown>)[part];
        } else {
            return undefined;
        }
    }

    return typeof current === 'string' ? current : undefined;
}

function isValidIp(value: string): boolean {
    const trimmed = value.trim();
    const ipv4 = /^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/;
    const match = trimmed.match(ipv4);
    if (match) {
        return match.slice(1).every((part) => Number(part) >= 0 && Number(part) <= 255);
    }

    return trimmed.includes(':') && /^[0-9a-fA-F:]+$/.test(trimmed) && trimmed.length >= 2;
}

function buildInitialData(props: Props): FormData {
    const checks = { hardware: {} as Record<string, CheckEntry>, os_prep: {} as Record<string, CheckEntry> };
    Object.keys(props.checklist.hardware).forEach((key) => {
        checks.hardware[key] = props.checks?.hardware?.[key] ?? { result: '', note: '' };
    });
    Object.keys(props.checklist.os_prep).forEach((key) => {
        checks.os_prep[key] = props.checks?.os_prep?.[key] ?? { result: '', note: '' };
    });

    return {
        schedule_id: props.schedule ? String(props.schedule.id) : '',
        ip_address: props.record?.ip_address ?? '',
        os: props.record?.os ?? '',
        record_date: props.record?.record_date ?? props.today,
        technician_id: props.schedule?.technician_id ? String(props.schedule.technician_id) : '',
        scanner_app: props.record?.scanner_app ?? '',
        found: props.record?.found !== null && props.record?.found !== undefined ? String(props.record.found) : '',
        removed: props.record?.removed !== null && props.record?.removed !== undefined ? String(props.record.removed) : '',
        issues: props.record?.issues ?? '',
        action: props.record?.action ?? '',
        notes: props.record?.notes ?? '',
        user_consent: Boolean(props.record?.user_consent),
        checks,
    };
}

export default function MaintenanceFormPage(props: Props) {
    return <MaintenanceFormInner key={props.schedule?.id ?? 'no-schedule'} {...props} />;
}

function MaintenanceFormInner(props: Props) {
    const { schedule, record, options, checklist, isAdmin } = props;
    const [clientErrors, setClientErrors] = useState<Record<string, string>>({});
    const [reopenOpen, setReopenOpen] = useState(false);
    const form = useForm<FormData>(buildInitialData(props));
    const reopenForm = useForm({ reason: '' });

    if (!schedule) {
        return (
            <AppLayout title="Form Maintenance" breadcrumb={['Maintenance']}>
                <Card className="p-10 text-center">
                    <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-2xl">🛠️</div>
                    <h2 className="text-lg font-semibold text-slate-800">Pilih Jadwal Maintenance</h2>
                    <p className="mx-auto mt-2 max-w-md text-sm text-slate-500">
                        Form maintenance dibuka dari jadwal yang belum selesai. Buka halaman List Maintenance atau Jadwal Maintenance, lalu pilih tombol Mulai pada
                        jadwal yang akan dikerjakan.
                    </p>
                    <div className="mt-5 flex flex-wrap justify-center gap-2">
                        <ButtonLink href={maintenanceListRoute().url}>List Maintenance</ButtonLink>
                        <ButtonLink href={schedulesIndex().url} variant="secondary">Jadwal Maintenance</ButtonLink>
                    </div>
                </Card>
            </AppLayout>
        );
    }

    const locked = record?.submitted_at !== null && record?.submitted_at !== undefined;
    const serverErrors = form.errors as Record<string, unknown>;
    const firstServerError = Object.values(serverErrors).find((value) => typeof value === 'string') as string | undefined;
    const errorFor = (path: string): string | undefined => clientErrors[path] ?? dottedError(serverErrors, path);

    const validateForm = (complete: boolean): Record<string, string> => {
        const errors: Record<string, string> = {};
        const data = form.data;

        if (data.ip_address.trim() !== '' && !isValidIp(data.ip_address)) {
            errors.ip_address = 'Format IP address tidak valid (contoh: 192.168.10.25).';
        }
        if (complete) {
            if (data.ip_address.trim() === '') {
                errors.ip_address = 'IP address wajib diisi.';
            }
            if (data.os.trim() === '') {
                errors.os = 'Sistem operasi wajib diisi.';
            }
            if (data.record_date === '') {
                errors.record_date = 'Tanggal pemeriksaan wajib diisi.';
            }
        }

        Object.entries(checklist.hardware).forEach(([key, label]) => {
            const entry = data.checks.hardware[key] ?? { result: '', note: '' };
            if (complete && entry.result === '') {
                errors[`checks.hardware.${key}.result`] = `Hasil pemeriksaan ${label} wajib diisi.`;
            }
            if (entry.result === 'Bermasalah' && entry.note.trim() === '') {
                errors[`checks.hardware.${key}.note`] = `Catatan wajib diisi untuk ${label} yang bermasalah.`;
            }
        });

        Object.entries(checklist.os_prep).forEach(([key, label]) => {
            const entry = data.checks.os_prep[key] ?? { result: '', note: '' };
            if (complete && entry.result === '') {
                errors[`checks.os_prep.${key}.result`] = `Checklist "${label}" wajib diisi.`;
            }
        });

        const consentNeeded = CONSENT_KEYS.some((key) => data.checks.os_prep[key]?.result === 'Selesai');
        if (consentNeeded && !data.user_consent) {
            errors.user_consent = 'Centang konfirmasi bahwa pengguna sudah setuju sebelum menghapus riwayat browser atau software.';
        }

        return errors;
    };

    const setCheck = (section: 'hardware' | 'os_prep', key: string, field: 'result' | 'note', value: string) => {
        form.setData((data) => ({
            ...data,
            checks: {
                ...data.checks,
                [section]: {
                    ...data.checks[section],
                    [key]: {
                        ...(data.checks[section][key] ?? { result: '', note: '' }),
                        [field]: value,
                    },
                },
            },
        }));
    };

    const handleSaveDraft = () => {
        const errors = validateForm(false);
        setClientErrors(errors);
        if (Object.keys(errors).length > 0) {
            return;
        }
        form.clearErrors();
        form.post(save().url, { preserveScroll: true });
    };

    const handleSubmit = () => {
        const errors = validateForm(true);
        setClientErrors(errors);
        if (Object.keys(errors).length > 0) {
            return;
        }
        form.clearErrors();
        form.post(submitRecord(schedule.id).url, { preserveScroll: true });
    };

    const submitReopen = () => {
        reopenForm.post(reopen(schedule.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                setReopenOpen(false);
                reopenForm.reset();
            },
        });
    };

    const consentNeeded = CONSENT_KEYS.some((key) => form.data.checks.os_prep[key]?.result === 'Selesai');

    return (
        <AppLayout
            title="Form Maintenance"
            breadcrumb={['Maintenance', 'Form Maintenance']}
            actions={
                <>
                    <ButtonLink href={maintenanceListRoute().url} variant="secondary">Kembali</ButtonLink>
                    {locked && isAdmin && (
                        <Button variant="warning" onClick={() => setReopenOpen(true)}>
                            Buka Kembali Form
                        </Button>
                    )}
                </>
            }
        >
            <div className="space-y-4">
                {locked && (
                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <span>
                            Form ini sudah disubmit pada <strong>{record?.submitted_at_formatted ?? '-'}</strong>
                            {record?.submitted_by ? ` oleh ${record.submitted_by}` : ''} dan terkunci.
                            {record?.unlock_reason ? ` Dibuka kembali sebelumnya dengan alasan: ${record.unlock_reason}` : ''}
                        </span>
                        <Badge className="border-emerald-200 bg-white text-emerald-700">Terkunci</Badge>
                    </div>
                )}
                {firstServerError && (
                    <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{firstServerError}</div>
                )}
                {Object.keys(clientErrors).length > 0 && (
                    <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Periksa kembali field yang ditandai sebelum melanjutkan.
                    </div>
                )}

                <Card className="p-4">
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h2 className="text-base font-semibold text-slate-800">A. Background dan Parameter</h2>
                        <Badge className={statusClass(schedule.status_label)}>{schedule.status_label}</Badge>
                    </div>
                    <div className="mb-4 grid gap-3 rounded-lg bg-slate-50 p-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Pengguna</p>
                            <p className="font-medium text-slate-800">{schedule.employee.name ?? '-'}</p>
                            <p className="text-xs text-slate-500">NIK: {schedule.employee.nik ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Lokasi / Departemen</p>
                            <p className="font-medium text-slate-800">{schedule.location ?? '-'}</p>
                            <p className="text-xs text-slate-500">{schedule.department ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Aset yang Diperiksa</p>
                            <p className="font-medium text-slate-800">{schedule.item.name ?? '-'}</p>
                            <p className="font-mono text-xs text-slate-500">
                                {schedule.item.code ?? '-'} · {schedule.item.item_group ?? '-'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-slate-500 uppercase">Tanggal Rencana</p>
                            <p className="font-medium text-slate-800">{schedule.planned_date}</p>
                            <p className="text-xs text-slate-500">
                                {schedule.year} · Triwulan {schedule.quarter} (Q{schedule.quarter})
                            </p>
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Field label="IP Address" required error={errorFor('ip_address')} hint="Contoh: 192.168.10.25">
                            <input
                                className={inputClass}
                                value={form.data.ip_address}
                                disabled={locked}
                                onChange={(event) => form.setData('ip_address', event.target.value)}
                                placeholder="192.168.10.25"
                            />
                        </Field>
                        <Field label="Sistem Operasi" required error={errorFor('os')}>
                            <input
                                className={inputClass}
                                value={form.data.os}
                                disabled={locked}
                                onChange={(event) => form.setData('os', event.target.value)}
                                placeholder="Contoh: Windows 11 Pro"
                            />
                        </Field>
                        <Field label="Tanggal Pemeriksaan" required error={errorFor('record_date')}>
                            <input
                                type="date"
                                className={inputClass}
                                value={form.data.record_date}
                                disabled={locked}
                                onChange={(event) => form.setData('record_date', event.target.value)}
                            />
                        </Field>
                        <Field label="Teknisi" error={errorFor('technician_id')}>
                            <select
                                className={inputClass}
                                value={form.data.technician_id}
                                disabled={locked}
                                onChange={(event) => form.setData('technician_id', event.target.value)}
                            >
                                <option value="">Pilih teknisi</option>
                                {options.technicians.map((technician) => (
                                    <option key={technician.id} value={technician.id}>
                                        {technician.username}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>
                </Card>

                <Card className="p-4">
                    <h2 className="mb-1 text-base font-semibold text-slate-800">B. Hardware Diagnostic</h2>
                    <p className="mb-3 text-xs text-slate-500">Isi hasil pemeriksaan tiap komponen. Catatan wajib diisi jika hasilnya Bermasalah.</p>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-600 uppercase">
                                <tr>
                                    <th className="w-44 px-3 py-2.5">Komponen</th>
                                    <th className="w-48 px-3 py-2.5">Hasil</th>
                                    <th className="px-3 py-2.5">Catatan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {Object.entries(checklist.hardware).map(([key, label]) => {
                                    const entry = form.data.checks.hardware[key] ?? { result: '', note: '' };
                                    const resultError = errorFor(`checks.hardware.${key}.result`);
                                    const noteError = errorFor(`checks.hardware.${key}.note`);
                                    return (
                                        <tr key={key}>
                                            <td className="px-3 py-2.5 align-top font-medium text-slate-700">{label}</td>
                                            <td className="px-3 py-2.5 align-top">
                                                <select
                                                    className={`${inputClass} ${resultError ? 'border-red-400' : ''}`}
                                                    value={entry.result}
                                                    disabled={locked}
                                                    onChange={(event) => setCheck('hardware', key, 'result', event.target.value)}
                                                >
                                                    <option value="">- Pilih -</option>
                                                    {checklist.hardware_results.map((result) => (
                                                        <option key={result} value={result}>
                                                            {result}
                                                        </option>
                                                    ))}
                                                </select>
                                                {resultError && <p className="mt-1 text-xs text-red-600">{resultError}</p>}
                                            </td>
                                            <td className="px-3 py-2.5 align-top">
                                                <input
                                                    className={`${inputClass} ${noteError ? 'border-red-400' : ''}`}
                                                    value={entry.note}
                                                    disabled={locked}
                                                    onChange={(event) => setCheck('hardware', key, 'note', event.target.value)}
                                                    placeholder={entry.result === 'Bermasalah' ? 'Wajib diisi untuk komponen bermasalah' : 'Catatan opsional'}
                                                />
                                                {noteError && <p className="mt-1 text-xs text-red-600">{noteError}</p>}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card className="p-4">
                    <h2 className="mb-1 text-base font-semibold text-slate-800">C. Operating System Service Preparation</h2>
                    <p className="mb-3 text-xs text-slate-500">Pilih Selesai, Tidak, atau N/A untuk setiap langkah persiapan sistem operasi.</p>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[560px] text-left text-sm">
                            <thead className="bg-slate-50 text-xs text-slate-600 uppercase">
                                <tr>
                                    <th className="px-3 py-2.5">Checklist</th>
                                    <th className="w-56 px-3 py-2.5">Hasil</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {Object.entries(checklist.os_prep).map(([key, label]) => {
                                    const entry = form.data.checks.os_prep[key] ?? { result: '', note: '' };
                                    const resultError = errorFor(`checks.os_prep.${key}.result`);
                                    return (
                                        <tr key={key}>
                                            <td className="px-3 py-2.5 align-middle text-slate-700">{label}</td>
                                            <td className="px-3 py-2.5 align-middle">
                                                <select
                                                    className={`${inputClass} ${resultError ? 'border-red-400' : ''}`}
                                                    value={entry.result}
                                                    disabled={locked}
                                                    onChange={(event) => setCheck('os_prep', key, 'result', event.target.value)}
                                                >
                                                    <option value="">- Pilih -</option>
                                                    {checklist.os_results.map((result) => (
                                                        <option key={result} value={result}>
                                                            {result}
                                                        </option>
                                                    ))}
                                                </select>
                                                {resultError && <p className="mt-1 text-xs text-red-600">{resultError}</p>}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                    <label
                        className={`mt-4 flex cursor-pointer items-start gap-2 rounded-lg border p-3 text-sm ${
                            errorFor('user_consent') ? 'border-red-300 bg-red-50' : consentNeeded ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50'
                        }`}
                    >
                        <input
                            type="checkbox"
                            className="mt-0.5 h-4 w-4"
                            checked={form.data.user_consent}
                            disabled={locked}
                            onChange={(event) => form.setData('user_consent', event.target.checked)}
                        />
                        <span className="text-slate-700">
                            Saya konfirmasi pengguna sudah menyetujui sebelum menghapus riwayat browser, file sementara internet, atau software yang tidak terpakai.
                            {consentNeeded && <span className="mt-1 block text-xs font-medium text-amber-700">Wajib dicentang karena ada langkah yang dipilih Selesai.</span>}
                            {errorFor('user_consent') && <span className="mt-1 block text-xs font-medium text-red-700">{errorFor('user_consent')}</span>}
                        </span>
                    </label>
                </Card>

                <Card className="p-4">
                    <h2 className="mb-3 text-base font-semibold text-slate-800">D. Virus and Spyware Scan and Removal</h2>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Field label="Aplikasi Scanner" error={errorFor('scanner_app')}>
                            <input
                                className={inputClass}
                                value={form.data.scanner_app}
                                disabled={locked}
                                onChange={(event) => form.setData('scanner_app', event.target.value)}
                                placeholder="Contoh: Windows Defender"
                            />
                        </Field>
                        <Field label="Found (jumlah)" error={errorFor('found')}>
                            <input
                                type="number"
                                min={0}
                                className={inputClass}
                                value={form.data.found}
                                disabled={locked}
                                onChange={(event) => form.setData('found', event.target.value)}
                            />
                        </Field>
                        <Field label="Removed (jumlah)" error={errorFor('removed')}>
                            <input
                                type="number"
                                min={0}
                                className={inputClass}
                                value={form.data.removed}
                                disabled={locked}
                                onChange={(event) => form.setData('removed', event.target.value)}
                            />
                        </Field>
                        <Field label="Issues" error={errorFor('issues')}>
                            <input
                                className={inputClass}
                                value={form.data.issues}
                                disabled={locked}
                                onChange={(event) => form.setData('issues', event.target.value)}
                                placeholder="Temuan / kendala"
                            />
                        </Field>
                        <Field label="Action" error={errorFor('action')} className="sm:col-span-2 lg:col-span-4">
                            <textarea
                                className={`${inputClass} min-h-20`}
                                value={form.data.action}
                                disabled={locked}
                                onChange={(event) => form.setData('action', event.target.value)}
                                placeholder="Tindakan yang dilakukan"
                            />
                        </Field>
                    </div>
                </Card>

                <Card className="p-4">
                    <h2 className="mb-3 text-base font-semibold text-slate-800">E. Technical Notes</h2>
                    <Field label="Catatan Teknisi" error={errorFor('notes')}>
                        <textarea
                            className={`${inputClass} min-h-24`}
                            value={form.data.notes}
                            disabled={locked}
                            onChange={(event) => form.setData('notes', event.target.value)}
                            placeholder="Catatan teknis hasil maintenance"
                        />
                    </Field>
                </Card>

                {!locked && (
                    <div className="flex flex-wrap justify-end gap-2 pb-2">
                        <Button variant="secondary" onClick={handleSaveDraft} disabled={form.processing}>
                            Simpan Draf
                        </Button>
                        <Button onClick={handleSubmit} disabled={form.processing}>
                            {form.processing ? 'Memproses...' : 'Submit'}
                        </Button>
                    </div>
                )}
            </div>

            <FormModal
                open={reopenOpen}
                title="Buka Kembali Form Maintenance"
                onClose={() => setReopenOpen(false)}
                onSubmit={submitReopen}
                processing={reopenForm.processing}
                submitLabel="Buka Kembali"
            >
                <p className="text-sm text-slate-600">
                    Form yang sudah disubmit akan dibuka kembali agar bisa diperbaiki. Alasan pembukaan wajib diisi dan tercatat.
                </p>
                <Field label="Alasan" required error={reopenForm.errors.reason}>
                    <textarea
                        className={`${inputClass} min-h-20`}
                        value={reopenForm.data.reason}
                        onChange={(event) => reopenForm.setData('reason', event.target.value)}
                    />
                </Field>
            </FormModal>
        </AppLayout>
    );
}
