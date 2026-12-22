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

#[Fillable(['name', 'department_id', 'category_id', 'brand_id'])]
class ItemGroup extends Model
{
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /**
     * @param  Builder<ItemGroup>  $query
     */
    public function scopeWithStockCounts(Builder $query): void
    {
        $query->withCount([
            'items as available_count' => fn (Builder $q) => $q
                ->where('status', ItemStatus::Available->value)
                ->where('quality', 'Baik'),
            'items as used_count' => fn (Builder $q) => $q->where('status', ItemStatus::Used->value),
            'items as total_count',
        ]);
    }
}
