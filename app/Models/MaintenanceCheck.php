<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['record_id', 'section', 'check_key', 'result', 'note'])]
class MaintenanceCheck extends Model
{
    use Auditable, HasFactory;

    /**
     * @return BelongsTo<MaintenanceRecord, $this>
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'record_id');
    }
}
