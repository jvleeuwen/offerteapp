<?php

namespace App\Models\Traits;

use App\Models\AuditLog;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            static::writeAuditLog($model, 'created', null, static::filterAuditAttributes($model->getAttributes()));
        });

        static::updated(function (Model $model) {
            $changes = static::filterAuditAttributes($model->getChanges());
            unset($changes['updated_at']);

            if (empty($changes)) {
                return;
            }

            $oldValues = [];
            foreach (array_keys($changes) as $key) {
                $oldValues[$key] = $model->getOriginal($key);
            }

            static::writeAuditLog($model, 'updated', static::filterAuditAttributes($oldValues), $changes);
        });

        static::deleted(function (Model $model) {
            static::writeAuditLog($model, 'deleted', static::filterAuditAttributes($model->getOriginal()), null);
        });
    }

    /**
     * @param array<string, mixed>|null $oldValues
     * @param array<string, mixed>|null $newValues
     */
    protected static function writeAuditLog(Model $model, string $event, ?array $oldValues, ?array $newValues): void
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_auth()->check() ? backpack_user() : null;

        $orgId = $model instanceof Organisation
            ? $model->id
            : ($model->getAttribute('organisation_id') ?? $user?->organisation_id);

        if (!$orgId) {
            return;
        }

        $label = $model->getAttribute('quote_number')
            ?? $model->getAttribute('order_number')
            ?? $model->getAttribute('company_name')
            ?? $model->getAttribute('name')
            ?? ('#' . $model->getKey());

        AuditLog::withoutGlobalScopes()->create([
            'organisation_id' => $orgId,
            'user_id'         => $user?->id,
            'event'           => $event,
            'auditable_type'  => $model::class,
            'auditable_id'    => (int) $model->getKey(),
            'subject_label'   => (string) $label,
            'old_values'      => $oldValues,
            'new_values'      => $newValues,
            'ip_address'      => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    protected static function filterAuditAttributes(array $attributes): array
    {
        $excluded = ['password', 'remember_token', 'created_at', 'updated_at'];

        return array_diff_key($attributes, array_flip($excluded));
    }
}
