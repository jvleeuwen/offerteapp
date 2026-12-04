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
            if (backpack_auth()->check()) {
                $model->organisation_id = backpack_user()->organisation_id;
            }
        });

        static::updating(function ($model) {
            if (backpack_auth()->check()) {
                $model->organisation_id = backpack_user()->organisation_id;
            }
        });

        static::addGlobalScope('organisation', function (Builder $builder) {
            if (backpack_auth()->check()) {
                $orgId = backpack_user()->organisation_id;
                if ($orgId) {
                    $builder->where($builder->getQuery()->from . '.organisation_id', $orgId);
                } else {
                    // Platform Admin without an organisation sees 0 private tenant records
                    $builder->whereRaw('1 = 0');
                }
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
