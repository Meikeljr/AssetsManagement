<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'is_active'])]
class Brand extends Model
{
    use Auditable, HasFactory;

    protected $table = 'brands';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return HasMany<ItemGroup, $this>
     */
    public function itemGroups(): HasMany
    {
        return $this->hasMany(ItemGroup::class);
    }
}
