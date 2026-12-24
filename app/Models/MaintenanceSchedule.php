<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $item_id
 * @property int $year
 * @property int $quarter
 * @property Carbon $planned_date
 * @property int|null $technician_id
 * @property string $status
 * @property Carbon|null $created_at
 */
#[Fillable(['employee_id', 'item_id', 'year', 'quarter', 'planned_date', 'technician_id', 'status'])]
class MaintenanceSchedule extends Model
{
    use Auditable, HasFactory;

    protected $appends = ['effective_status'];

    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'technician_id');
    }

    /**
     * @return HasOne<MaintenanceRecord, $this>
     */
    public function record(): HasOne
    {
        return $this->hasOne(MaintenanceRecord::class, 'schedule_id');
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->relationLoaded('record') ? $this->record?->submitted_at !== null : $this->record()->whereNotNull('submitted_at')->exists()) {
            return 'done';
        }

        if ($this->status === 'draft' || ($this->relationLoaded('record') ? $this->record !== null : $this->record()->exists())) {
            return 'draft';
        }

        if ($this->planned_date !== null && $this->planned_date->isBefore(today())) {
            return 'late';
        }

        return 'scheduled';
    }

    public function effectiveStatusLabel(): string
    {
        return match ($this->effective_status) {
            'done' => 'Selesai',
            'draft' => 'Draf',
            'late' => 'Terlambat',
            default => 'Terjadwal',
        };
    }
}
