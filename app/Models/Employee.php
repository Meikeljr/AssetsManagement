<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['nik', 'name', 'department_id', 'affiliation_id', 'location_id', 'phone', 'email', 'is_active'])]
class Employee extends Model
{
    use Auditable, HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Affiliation, $this>
     */
    public function affiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<Mutation, $this>
     */
    public function mutations(): HasMany
    {
        return $this->hasMany(Mutation::class);
    }

    /**
     * @return HasOne<Mutation, $this>
     */
    public function activeMutation(): HasOne
    {
        return $this->hasOne(Mutation::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query) => $query->active()
        );
    }

    /**
     * @return HasManyThrough<Item, Mutation, $this>
     */
    public function heldItems(): HasManyThrough
    {
        return $this->hasManyThrough(Item::class, Mutation::class)
            ->whereIn('mutations.type', ['handover', 'transfer'])
            ->whereNull('mutations.returned_at')
            ->whereNull('mutations.cancelled_at');
    }

    /**
     * @return HasMany<MaintenanceSchedule, $this>
     */
    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function holdsItems(): bool
    {
        return $this->activeMutation()->exists();
    }
}
