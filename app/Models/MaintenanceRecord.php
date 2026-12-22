<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $schedule_id
 * @property string|null $ip_address
 * @property string|null $os
 * @property Carbon|null $record_date
 * @property string|null $scanner_app
 * @property int $found
 * @property int $removed
 * @property string|null $issues
 * @property string|null $action
 * @property string|null $notes
 * @property bool $user_consent
 * @property Carbon|null $submitted_at
 */
#[Fillable([
    'schedule_id', 'ip_address', 'os', 'record_date', 'scanner_app', 'found',
    'removed', 'issues', 'action', 'notes', 'user_consent', 'submitted_at',
    'submitted_by', 'created_by', 'unlocked_by', 'unlock_reason',
])]
class MaintenanceRecord extends Model
{
    use Auditable, HasFactory;

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'submitted_at' => 'datetime',
            'user_consent' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<MaintenanceSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'schedule_id');
    }

    /**
     * @return HasMany<MaintenanceCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(MaintenanceCheck::class, 'record_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'submitted_by');
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }
}
