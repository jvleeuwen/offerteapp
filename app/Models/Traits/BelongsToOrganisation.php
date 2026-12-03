<?php

namespace App\Models\Traits;

use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganisation
{
    protected static function bootBelongsToOrganisation(): void
    {
        // Auto-assign organisation_id on create
        static::creating(function ($model) {
            if (!$model->organisation_id && backpack_auth()->check() && backpack_user()->organisation_id) {
                $model->organisation_id = backpack_user()->organisation_id;
            }
        });

        // Filter all queries by organisation_id (unless super admin)
        static::addGlobalScope('organisation', function (Builder $builder) {
            if (backpack_auth()->check() && !backpack_user()->is_super_admin) {
                $builder->where($builder->getQuery()->from . '.organisation_id', backpack_user()->organisation_id);
            }
        });
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }
}
