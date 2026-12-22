<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Account;
use App\Models\MaintenanceCheck;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Support\MaintenanceChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceRecordController extends Controller
{
    public function edit(Request $request, ?MaintenanceSchedule $schedule = null): Response
    {
        if ($schedule === null) {
            return Inertia::render('maintenance/form', [
                'schedule' => null,
                'record' => null,
                'checks' => null,
                'options' => ['technicians' => $this->technicians()],
                'checklist' => $this->checklistConfig(),
                'canFill' => $request->user()->allows('fill_maintenance'),
                'isAdmin' => $request->user()->allows('manage_maintenance'),
                'today' => now()->toDateString(),
            ]);
        }

        $schedule->load(['employee.department', 'employee.location', 'item.itemGroup', 'technician', 'record.checks', 'record.submitter']);
        $record = $schedule->record;

        $checks = [];
        foreach (['hardware' => MaintenanceChecklist::HARDWARE, 'os_prep' => MaintenanceChecklist::OS_PREP] as $section => $keys) {
            foreach ($keys as $key => $label) {
                $check = $record?->checks->firstWhere(fn (MaintenanceCheck $c) => $c->section === $section && $c->check_key === $key);
                $checks[$section][$key] = [
                    'result' => $check?->result ?? '',
                    'note' => $check?->note ?? '',
                ];
            }
        }

        return Inertia::render('maintenance/form', [
            'schedule' => [
                'id' => $schedule->id,
                'employee' => [
                    'name' => $schedule->employee?->name,
                    'nik' => $schedule->employee?->nik,
                ],
                'location' => $schedule->employee?->location?->name,
                'department' => $schedule->employee?->department?->name,
                'item' => [
                    'name' => $schedule->item?->name,
                    'code' => $schedule->item?->code,
                    'item_group' => $schedule->item?->itemGroup?->name,
                ],
                'planned_date' => $schedule->planned_date->format('d F Y'),
                'year' => $schedule->year,
                'quarter' => $schedule->quarter,
                'technician_id' => $schedule->technician_id,
                'status' => $schedule->effective_status,
                'status_label' => $schedule->effectiveStatusLabel(),
            ],
            'record' => $record === null ? null : [
                'id' => $record->id,
                'ip_address' => $record->ip_address,
                'os' => $record->os,
                'record_date' => $record->record_date?->toDateString(),
                'scanner_app' => $record->scanner_app,
                'found' => $record->found,
                'removed' => $record->removed,
                'issues' => $record->issues,
                'action' => $record->action,
                'notes' => $record->notes,
                'user_consent' => (bool) $record->user_consent,
                'submitted_at' => $record->submitted_at?->toDateTimeString(),
                'submitted_at_formatted' => $record->submitted_at?->format('d F Y H:i'),
                'submitted_by' => $record->submitter?->username,
                'unlock_reason' => $record->unlock_reason,
            ],
            'checks' => $checks,
            'options' => ['technicians' => $this->technicians()],
            'checklist' => $this->checklistConfig(),
            'canFill' => $request->user()->allows('fill_maintenance'),
            'isAdmin' => $request->user()->allows('manage_maintenance'),
            'today' => now()->toDateString(),
        ]);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'schedule_id' => ['required', 'integer', 'exists:maintenance_schedules,id'],
        ]);
        $schedule = MaintenanceSchedule::query()->findOrFail($data['schedule_id']);

        $this->persist($schedule, $request, false);

        return back()->with('success', 'Draf maintenance berhasil disimpan.');
    }

    public function submit(Request $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        $record = $schedule->record()->first();

        if ($record !== null && $record->submitted_at !== null) {
            throw ValidationException::withMessages([
                'schedule' => 'Form maintenance ini sudah disubmit dan terkunci.',
            ]);
        }

        $hasPayload = $request->hasAny([
            'ip_address', 'os', 'record_date', 'checks', 'scanner_app', 'found',
            'removed', 'issues', 'action', 'notes', 'user_consent', 'technician_id',
        ]);

        if (! $hasPayload && $record !== null) {
            $this->validateStoredRecord($record);
        } else {
            $record = $this->persist($schedule, $request, true);
        }

        $record->update([
            'submitted_at' => now(),
            'submitted_by' => $request->user()->id,
        ]);
        $schedule->update(['status' => 'done']);

        return back()->with('success', 'Form maintenance berhasil disubmit.');
    }

    public function reopen(Request $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $record = $schedule->record()->first();
        if ($record === null || $record->submitted_at === null) {
            return back()->with('error', 'Form maintenance belum disubmit atau sudah terbuka.');
        }

        $record->update([
            'submitted_at' => null,
            'submitted_by' => null,
            'unlocked_by' => $request->user()->id,
            'unlock_reason' => $data['reason'],
        ]);
        $schedule->update(['status' => 'draft']);

        return back()->with('success', 'Form maintenance berhasil dibuka kembali.');
    }

    private function persist(MaintenanceSchedule $schedule, Request $request, bool $submitting): MaintenanceRecord
    {
        $record = $schedule->record()->first();
        if ($record !== null && $record->submitted_at !== null) {
            throw ValidationException::withMessages([
                'schedule' => 'Form maintenance yang sudah disubmit terkunci. Admin dapat membukanya kembali dengan alasan.',
            ]);
        }

        $required = $submitting ? 'required' : 'nullable';
        $data = $request->validate([
            'ip_address' => [$required, 'ip'],
            'os' => [$required, 'string', 'max:255'],
            'record_date' => [$required, 'date'],
            'technician_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'scanner_app' => ['nullable', 'string', 'max:255'],
            'found' => ['nullable', 'integer', 'min:0'],
            'removed' => ['nullable', 'integer', 'min:0'],
            'issues' => ['nullable', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'user_consent' => ['sometimes', 'boolean'],
            'checks' => ['sometimes', 'array'],
        ]);

        $technicianId = $data['technician_id'] ?? null;
        unset($data['technician_id'], $data['checks']);

        if (array_key_exists('user_consent', $data)) {
            $data['user_consent'] = (bool) $data['user_consent'];
        }

        if ($record === null) {
            $record = MaintenanceRecord::query()->create([
                ...$data,
                'schedule_id' => $schedule->id,
                'found' => $data['found'] ?? 0,
                'removed' => $data['removed'] ?? 0,
                'user_consent' => $data['user_consent'] ?? false,
                'created_by' => auth()->id(),
            ]);
        } else {
            $record->update($data);
        }

        $checksInput = $request->input('checks');
        if (is_array($checksInput)) {
            foreach (['hardware' => [MaintenanceChecklist::HARDWARE, MaintenanceChecklist::HARDWARE_RESULTS], 'os_prep' => [MaintenanceChecklist::OS_PREP, MaintenanceChecklist::OS_RESULTS]] as $section => [$keys, $allowed]) {
                foreach (array_keys($keys) as $key) {
                    $entry = $checksInput[$section][$key] ?? null;
                    if (! is_array($entry)) {
                        continue;
                    }

                    $result = trim((string) ($entry['result'] ?? ''));
                    $note = trim((string) ($entry['note'] ?? ''));
                    $note = $note === '' ? null : $note;

                    if ($result !== '' && ! in_array($result, $allowed, true)) {
                        throw ValidationException::withMessages([
                            "checks.{$section}.{$key}.result" => 'Pilihan hasil pemeriksaan tidak valid.',
                        ]);
                    }

                    if ($result === '') {
                        MaintenanceCheck::query()
                            ->where('record_id', $record->id)
                            ->where('section', $section)
                            ->where('check_key', $key)
                            ->delete();

                        continue;
                    }

                    MaintenanceCheck::query()->updateOrCreate(
                        ['record_id' => $record->id, 'section' => $section, 'check_key' => $key],
                        ['result' => $result, 'note' => $note]
                    );
                }
            }
        }

        if ($request->has('technician_id')) {
            $schedule->technician_id = $technicianId;
        }
        if ($schedule->status !== 'done') {
            $schedule->status = 'draft';
        }
        $schedule->save();

        $record->refresh()->load('checks');
        $this->assertChecklistRules($record, $submitting);

        return $record;
    }

    private function validateStoredRecord(MaintenanceRecord $record): void
    {
        $record->load('checks');
        $this->assertChecklistRules($record, true);
    }

    private function assertChecklistRules(MaintenanceRecord $record, bool $requireComplete): void
    {
        $checks = $record->checks->keyBy(fn (MaintenanceCheck $check) => $check->section.'.'.$check->check_key);
        $errors = [];

        if ($requireComplete) {
            $validator = Validator::make(
                ['ip_address' => $record->ip_address],
                ['ip_address' => ['required', 'ip']]
            );
            if ($validator->fails()) {
                $errors['ip_address'] = 'IP address wajib diisi dengan format IPv4/IPv6 yang valid.';
            }
            if (trim((string) $record->os) === '') {
                $errors['os'] = 'Sistem operasi wajib diisi.';
            }
            if ($record->record_date === null) {
                $errors['record_date'] = 'Tanggal pemeriksaan wajib diisi.';
            }
        }

        foreach (MaintenanceChecklist::HARDWARE as $key => $label) {
            $check = $checks->get('hardware.'.$key);
            if ($check !== null && $check->result === 'Bermasalah' && trim((string) $check->note) === '') {
                $errors['checks.hardware.'.$key.'.note'] = "Catatan wajib diisi untuk komponen {$label} yang bermasalah.";
            }
            if ($requireComplete && ($check === null || ! in_array($check->result, MaintenanceChecklist::HARDWARE_RESULTS, true))) {
                $errors['checks.hardware.'.$key.'.result'] = "Hasil pemeriksaan {$label} wajib diisi.";
            }
        }

        foreach (MaintenanceChecklist::OS_PREP as $key => $label) {
            $check = $checks->get('os_prep.'.$key);
            if ($requireComplete && ($check === null || ! in_array($check->result, MaintenanceChecklist::OS_RESULTS, true))) {
                $errors['checks.os_prep.'.$key.'.result'] = "Checklist \"{$label}\" wajib diisi.";
            }
        }

        foreach (MaintenanceChecklist::CONSENT_KEYS as $key) {
            $check = $checks->get('os_prep.'.$key);
            if ($check !== null && $check->result === 'Selesai' && ! $record->user_consent) {
                $errors['user_consent'] = 'Konfirmasi persetujuan pengguna wajib dicentang sebelum menghapus riwayat browser atau software.';
                break;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array<int, array{id: int, username: string, email: string}>
     */
    private function technicians(): array
    {
        return Account::query()
            ->whereIn('role', [Role::Technician->value, Role::Admin->value])
            ->where('is_active', true)
            ->orderBy('username')
            ->get(['id', 'username', 'email'])
            ->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    private function checklistConfig(): array
    {
        return [
            'hardware' => MaintenanceChecklist::HARDWARE,
            'os_prep' => MaintenanceChecklist::OS_PREP,
            'hardware_results' => MaintenanceChecklist::HARDWARE_RESULTS,
            'os_results' => MaintenanceChecklist::OS_RESULTS,
        ];
    }
}
