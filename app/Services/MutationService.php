<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Mutation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MutationService
{
    /**
     * @param  array<int, int|string>  $itemIds
     * @return array{transaction_no: string, count: int}
     */
    public function create(
        MutationType $type,
        int $employeeId,
        string $mutationDate,
        array $itemIds,
        ?string $notes,
        ?int $accountId,
    ): array {
        if (! in_array($type, [MutationType::Handover, MutationType::Transfer], true)) {
            throw ValidationException::withMessages(['type' => 'Jenis mutasi tidak sesuai.']);
        }

        $employee = Employee::query()->find($employeeId);
        if ($employee === null || ! $employee->is_active) {
            throw ValidationException::withMessages(['employee_id' => 'Pengguna tidak ditemukan atau tidak aktif.']);
        }

        $itemIds = array_values(array_unique(array_map('intval', $itemIds)));
        if ($itemIds === []) {
            throw ValidationException::withMessages(['item_ids' => 'Pilih minimal satu item.']);
        }

        return DB::transaction(function () use ($type, $employee, $mutationDate, $itemIds, $notes, $accountId) {
            $items = Item::query()
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== count($itemIds)) {
                throw ValidationException::withMessages(['item_ids' => 'Sebagian item tidak ditemukan.']);
            }

            $errors = [];
            foreach ($items as $item) {
                if ($item->quality !== 'Baik') {
                    $errors[] = "Item {$item->code} berkualitas Rusak dan tidak dapat diserahkan.";

                    continue;
                }

                if ($type === MutationType::Handover) {
                    if ($item->status === ItemStatus::Used) {
                        $errors[] = "Item {$item->code} sedang dipegang pengguna lain.";
                    } elseif ($item->status !== ItemStatus::Available) {
                        $errors[] = "Item {$item->code} berstatus {$item->displayStatus()} dan tidak dapat diserahkan.";
                    }
                } else {
                    if ($item->status === ItemStatus::Available) {
                        $errors[] = "Item {$item->code} belum dipegang pengguna lain.";
                    } elseif ($item->status !== ItemStatus::Used) {
                        $errors[] = "Item {$item->code} berstatus {$item->displayStatus()} dan tidak dapat dipindahkan.";
                    } else {
                        $active = Mutation::query()->where('item_id', $item->id)->active()->first();
                        if ($active === null) {
                            $errors[] = "Item {$item->code} tidak memiliki pemegang aktif.";
                        } elseif ($active->employee_id === $employee->id) {
                            $errors[] = "Item {$item->code} sudah dipegang oleh {$employee->name}.";
                        }
                    }
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages(['item_ids' => implode(' ', $errors)]);
            }

            $transactionNo = $this->nextTransactionNumber();
            $count = 0;

            foreach ($items as $item) {
                if ($type === MutationType::Handover) {
                    Mutation::query()->create([
                        'transaction_no' => $transactionNo,
                        'item_id' => $item->id,
                        'employee_id' => $employee->id,
                        'affiliation_id' => $employee->affiliation_id,
                        'type' => MutationType::Handover,
                        'mutation_date' => $mutationDate,
                        'notes' => $notes,
                        'created_by' => $accountId,
                    ]);
                    $item->update(['status' => ItemStatus::Used]);
                } else {
                    $active = Mutation::query()
                        ->where('item_id', $item->id)
                        ->active()
                        ->lockForUpdate()
                        ->firstOrFail();

                    $previousId = $active->id;
                    $fromEmployeeId = $active->employee_id;
                    $active->update(['returned_at' => now()]);

                    Mutation::query()->create([
                        'transaction_no' => $transactionNo,
                        'item_id' => $item->id,
                        'employee_id' => $employee->id,
                        'affiliation_id' => $employee->affiliation_id,
                        'from_employee_id' => $fromEmployeeId,
                        'previous_mutation_id' => $previousId,
                        'type' => MutationType::Transfer,
                        'mutation_date' => $mutationDate,
                        'notes' => $notes,
                        'created_by' => $accountId,
                    ]);
                    $item->update(['status' => ItemStatus::Used]);
                }
                $count++;
            }

            return ['transaction_no' => $transactionNo, 'count' => $count];
        });
    }

    /**
     * @param  array<int, int|string>  $mutationIds
     * @param  array<int, int|string>  $damagedIds
     */
    public function returnItems(
        Mutation $transactionMutation,
        array $mutationIds,
        string $mutationDate,
        ?string $notes,
        array $damagedIds,
        ?int $accountId,
    ): int {
        $mutationIds = array_values(array_unique(array_map('intval', $mutationIds)));
        $damagedIds = array_values(array_unique(array_map('intval', $damagedIds)));

        if ($mutationIds === []) {
            throw ValidationException::withMessages(['mutation_ids' => 'Pilih minimal satu item untuk dikembalikan.']);
        }

        return DB::transaction(function () use ($transactionMutation, $mutationIds, $mutationDate, $notes, $damagedIds, $accountId) {
            $rows = Mutation::query()
                ->where('transaction_no', $transactionMutation->transaction_no)
                ->whereIn('id', $mutationIds)
                ->lockForUpdate()
                ->get();

            if ($rows->count() !== count($mutationIds)) {
                throw ValidationException::withMessages(['mutation_ids' => 'Item tidak termasuk dalam transaksi ini.']);
            }

            foreach ($rows as $row) {
                if (! $row->isActiveHolding()) {
                    throw ValidationException::withMessages([
                        'mutation_ids' => 'Sebagian item sudah dikembalikan atau dibatalkan.',
                    ]);
                }
            }

            $returnNo = $this->nextTransactionNumber();
            $count = 0;

            foreach ($rows->sortBy('id') as $row) {
                $item = Item::query()->whereKey($row->item_id)->lockForUpdate()->firstOrFail();
                $row->update(['returned_at' => now()]);

                $isDamaged = in_array($item->id, $damagedIds, true);
                $item->update([
                    'status' => ItemStatus::Available,
                    'quality' => $isDamaged ? 'Rusak' : $item->quality,
                ]);

                Mutation::query()->create([
                    'transaction_no' => $returnNo,
                    'item_id' => $item->id,
                    'employee_id' => $row->employee_id,
                    'affiliation_id' => $row->affiliation_id,
                    'type' => MutationType::Return,
                    'mutation_date' => $mutationDate,
                    'notes' => $isDamaged ? trim(($notes ?? '').' (dikembalikan dalam kondisi rusak)') : $notes,
                    'previous_mutation_id' => $row->id,
                    'returned_at' => now(),
                    'created_by' => $accountId,
                ]);
                $count++;
            }

            return $count;
        });
    }

    /**
     * @param  array{mutation_date: string, notes?: string|null, employee_id?: int|string|null, reason: string}  $data
     */
    public function update(Mutation $mutation, array $data, ?int $accountId): Mutation
    {
        if ($mutation->cancelled_at !== null) {
            throw ValidationException::withMessages(['reason' => 'Mutasi yang sudah dibatalkan tidak dapat diedit.']);
        }

        $reason = trim($data['reason']);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan perubahan wajib diisi.']);
        }

        $before = [
            'mutation_date' => $mutation->mutation_date->toDateString(),
            'notes' => $mutation->notes,
            'employee_id' => $mutation->employee_id,
            'affiliation_id' => $mutation->affiliation_id,
        ];

        $after = [
            'mutation_date' => $data['mutation_date'],
            'notes' => $data['notes'] ?? null,
        ];

        $newEmployeeId = isset($data['employee_id']) && $data['employee_id'] !== null
            ? (int) $data['employee_id']
            : null;

        if ($newEmployeeId !== null && $newEmployeeId !== $mutation->employee_id) {
            if (! $mutation->isActiveHolding()) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Pengguna hanya dapat diubah pada mutasi yang masih aktif.',
                ]);
            }

            $employee = Employee::query()->find($newEmployeeId);
            if ($employee === null || ! $employee->is_active) {
                throw ValidationException::withMessages(['employee_id' => 'Pengguna tidak ditemukan atau tidak aktif.']);
            }

            $otherActive = Mutation::query()
                ->where('item_id', $mutation->item_id)
                ->where('id', '!=', $mutation->id)
                ->active()
                ->exists();
            if ($otherActive) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Item sudah memiliki pemegang aktif lain.',
                ]);
            }

            $after['employee_id'] = $employee->id;
            $after['affiliation_id'] = $employee->affiliation_id;
        }

        $changedBefore = [];
        $changedAfter = [];
        foreach ($after as $key => $value) {
            if ((string) ($before[$key] ?? '') !== (string) ($value ?? '')) {
                $changedBefore[$key] = $before[$key] ?? null;
                $changedAfter[$key] = $value;
            }
        }

        DB::transaction(function () use ($mutation, $changedAfter, $changedBefore, $reason, $accountId): void {
            if ($changedAfter === []) {
                return;
            }

            Mutation::withoutEvents(function () use ($mutation, $changedAfter): void {
                $mutation->update($changedAfter);
            });

            AuditLog::query()->create([
                'account_id' => $accountId,
                'action' => 'updated',
                'entity' => 'Mutation',
                'entity_id' => $mutation->id,
                'changes' => [
                    'before' => $changedBefore,
                    'after' => $changedAfter,
                    'reason' => $reason,
                ],
                'created_at' => now(),
            ]);
        });

        return $mutation->refresh();
    }

    public function cancel(Mutation $mutation, string $reason, ?int $accountId): Mutation
    {
        if ($mutation->cancelled_at !== null) {
            throw ValidationException::withMessages(['reason' => 'Mutasi sudah dibatalkan sebelumnya.']);
        }

        if (! $mutation->isActiveHolding()) {
            throw ValidationException::withMessages([
                'reason' => 'Hanya mutasi serah terima atau pindah pengguna yang masih aktif yang dapat dibatalkan.',
            ]);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        DB::transaction(function () use ($mutation, $reason, $accountId): void {
            $locked = Mutation::query()->whereKey($mutation->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->whereKey($locked->item_id)->lockForUpdate()->firstOrFail();

            $previous = Mutation::query()
                ->where('item_id', $locked->item_id)
                ->where('id', '<', $locked->id)
                ->holding()
                ->whereNull('cancelled_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $restorePrevious = $locked->type === MutationType::Transfer
                && $previous !== null
                && $previous->returned_at !== null;

            Mutation::withoutEvents(function () use ($locked, $reason): void {
                $locked->update([
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                ]);
            });

            if ($restorePrevious && $previous !== null) {
                Mutation::withoutEvents(function () use ($previous): void {
                    $previous->update(['returned_at' => null]);
                });
            }

            $item->update([
                'status' => $restorePrevious ? ItemStatus::Used : ItemStatus::Available,
            ]);

            AuditLog::query()->create([
                'account_id' => $accountId,
                'action' => 'cancelled',
                'entity' => 'Mutation',
                'entity_id' => $locked->id,
                'changes' => [
                    'reason' => $reason,
                    'restored_mutation_id' => $restorePrevious ? $previous?->id : null,
                ],
                'created_at' => now(),
            ]);
        });

        return $mutation->refresh();
    }

    private function nextTransactionNumber(): string
    {
        return Cache::lock('mutation-txn-seq', 10)->block(5, function (): string {
            $prefix = 'MUT-'.now()->format('Ymd').'-';
            $sequence = Mutation::query()
                ->where('transaction_no', 'like', $prefix.'%')
                ->distinct()
                ->count('transaction_no') + 1;

            do {
                $number = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
                $sequence++;
            } while (Mutation::query()->where('transaction_no', $number)->exists());

            return $number;
        });
    }
}
