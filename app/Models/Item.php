<?php

namespace App\Models;

use App\Enums\ItemStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $item_group_id
 * @property int|null $vendor_id
 * @property int|null $color_id
 * @property Carbon $purchase_date
 * @property string $specification
 * @property string|null $price
 * @property string $quality
 * @property ItemStatus $status
 * @property Carbon|null $qr_generated_at
 * @property Carbon|null $disposed_at
 * @property string|null $disposal_reason
 */
#[Fillable([
    'code', 'name', 'item_group_id', 'vendor_id', 'color_id', 'purchase_date',
    'specification', 'price', 'quality', 'status', 'qr_generated_at',
    'disposed_at', 'disposal_reason',
])]
class Item extends Model
{
    use Auditable, HasFactory;

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'price' => 'decimal:2',
            'status' => ItemStatus::class,
            'qr_generated_at' => 'datetime',
            'disposed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ItemGroup, $this>
     */
    public function itemGroup(): BelongsTo
    {
        return $this->belongsTo(ItemGroup::class);
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Color, $this>
     */
    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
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
     * @return HasMany<MaintenanceSchedule, $this>
     */
    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === ItemStatus::Available && $this->quality === 'Baik';
    }

    public function canBeHandedOver(): bool
    {
        return $this->isAvailable();
    }

    public function canBeTransferred(): bool
    {
        return $this->status === ItemStatus::Used && $this->quality === 'Baik';
    }

    public function displayStatus(): string
    {
        if ($this->status === ItemStatus::Available && $this->quality !== 'Baik') {
            return 'Rusak';
        }

        return $this->status->label();
    }

    public function displayStatusClass(): string
    {
        if ($this->status === ItemStatus::Available && $this->quality !== 'Baik') {
            return 'bg-red-100 text-red-700 border-red-200';
        }

        return $this->status->badgeClass();
    }
}
