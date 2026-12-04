<?php

namespace App\Models\Traits;

use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $organisation_id
 * @property-read Organisation|null $organisation
 */
trait BelongsToOrganisation
{
    protected static function bootBelongsToOrganisation(): void
    {
        static::creating(function ($model) {
            /** @var \App\Models\User|null $user */
            $user = backpack_user();

            if ($user && !$user->isPlatformAdmin()) {
                $model->organisation_id = $user->organisation_id;
            } elseif (!$model->organisation_id && $user && $user->organisation_id) {
                $model->organisation_id = $user->organisation_id;
            }
        });

        static::updating(function ($model) {
            /** @var \App\Models\User|null $user */
            $user = backpack_user();

            if ($user && !$user->isPlatformAdmin()) {
                $model->organisation_id = $user->organisation_id;
            }
        });

        static::addGlobalScope('organisation', function (Builder $builder) {
            /** @var \App\Models\User|null $user */
            $user = backpack_user();

            if ($user && !$user->isPlatformAdmin()) {
                $builder->where($builder->getQuery()->from . '.organisation_id', $user->organisation_id);
            }
        });
    }

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }
}
