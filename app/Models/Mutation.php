<?php

namespace App\Models;

use App\Enums\MutationType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $transaction_no
 * @property int $item_id
 * @property int $employee_id
 * @property int|null $affiliation_id
 * @property MutationType $type
 * @property Carbon $mutation_date
 * @property string|null $notes
 * @property int|null $from_employee_id
 * @property int|null $previous_mutation_id
 * @property int|null $created_by
 * @property Carbon|null $returned_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 */
#[Fillable([
    'transaction_no', 'item_id', 'employee_id', 'affiliation_id', 'type',
    'mutation_date', 'notes', 'from_employee_id', 'previous_mutation_id',
    'created_by', 'returned_at', 'cancelled_at', 'cancel_reason',
])]
class Mutation extends Model
{
    use Auditable, HasFactory;

    protected function casts(): array
    {
        return [
            'type' => MutationType::class,
            'mutation_date' => 'date',
            'returned_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function fromEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'from_employee_id');
    }

    /**
     * @return BelongsTo<Affiliation, $this>
     */
    public function affiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
    }

    /**
     * @return BelongsTo<Mutation, $this>
     */
    public function previousMutation(): BelongsTo
    {
        return $this->belongsTo(Mutation::class, 'previous_mutation_id');
    }

    /**
     * @return BelongsTo<Account, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    /**
     * @param  Builder<Mutation>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('type', [MutationType::Handover->value, MutationType::Transfer->value])
            ->whereNull('returned_at')
            ->whereNull('cancelled_at');
    }

    /**
     * @param  Builder<Mutation>  $query
     */
    public function scopeHolding(Builder $query): void
    {
        $query->whereIn('type', [MutationType::Handover->value, MutationType::Transfer->value]);
    }

    public function isActiveHolding(): bool
    {
        return in_array($this->type, [MutationType::Handover, MutationType::Transfer], true)
            && $this->returned_at === null
            && $this->cancelled_at === null;
    }
}
