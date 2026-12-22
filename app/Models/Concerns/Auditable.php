<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            self::writeAudit($model, 'created', [
                'after' => self::auditValues($model->getAttributes()),
            ]);
        });

        static::updated(function (Model $model): void {
            $changes = $model->getChanges();
            unset($changes['updated_at']);

            if ($changes === []) {
                return;
            }

            $before = [];
            foreach (array_keys($changes) as $key) {
                $before[$key] = $model->getRawOriginal($key);
            }

            self::writeAudit($model, 'updated', [
                'before' => self::auditValues($before),
                'after' => self::auditValues($changes),
            ]);
        });

        static::deleted(function (Model $model): void {
            self::writeAudit($model, 'deleted', [
                'before' => self::auditValues($model->getAttributes()),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected static function writeAudit(Model $model, string $action, array $payload): void
    {
        AuditLog::query()->create([
            'account_id' => auth()->id(),
            'action' => $action,
            'entity' => class_basename($model),
            'entity_id' => $model->getKey(),
            'changes' => $payload,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected static function auditValues(array $values): array
    {
        unset($values['remember_token']);

        if (array_key_exists('password', $values)) {
            $values['password'] = '[diubah]';
        }

        return $values;
    }
}
