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
            if (backpack_auth()->check() && !backpack_user()->is_super_admin) {
                $model->organisation_id = backpack_user()->organisation_id;
            } elseif (!$model->organisation_id && backpack_auth()->check() && backpack_user()->organisation_id) {
                $model->organisation_id = backpack_user()->organisation_id;
            }
        });

        static::updating(function ($model) {
            if (backpack_auth()->check() && !backpack_user()->is_super_admin) {
                $model->organisation_id = backpack_user()->organisation_id;
            }
        });

        static::addGlobalScope('organisation', function (Builder $builder) {
            if (backpack_auth()->check() && !backpack_user()->is_super_admin) {
                $builder->where($builder->getQuery()->from . '.organisation_id', backpack_user()->organisation_id);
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
