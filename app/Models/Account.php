<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Auditable;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $username
 * @property string $email
 * @property string $password
 * @property Role $role
 * @property bool $is_active
 * @property int $failed_login_attempts
 * @property Carbon|null $locked_until
 */
#[Fillable(['username', 'email', 'password', 'role', 'is_active', 'failed_login_attempts', 'locked_until'])]
#[Hidden(['password', 'remember_token'])]
class Account extends Authenticatable
{
    /** @use HasFactory<AccountFactory> */
    use Auditable, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'locked_until' => 'datetime',
        ];
    }

    public function allows(string $ability): bool
    {
        return $this->is_active && $this->role->allows($ability);
    }

    /**
     * @return HasMany<Mutation, $this>
     */
    public function createdMutations(): HasMany
    {
        return $this->hasMany(Mutation::class, 'created_by');
    }

    /**
     * @return HasMany<MaintenanceSchedule, $this>
     */
    public function technicianSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class, 'technician_id');
    }
}
