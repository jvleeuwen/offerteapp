<?php

namespace App\Models;

use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\Auditable;

class MileageLog extends Model
{
    use CrudTrait, BelongsToOrganisation, Auditable;

    protected $fillable = [
        'organisation_id', 'order_id', 'customer_id', 'trip_date',
        'from_address', 'to_address', 'is_round_trip',
        'distance_km', 'rate_per_km', 'total_deduction', 'notes',
    ];

    protected $casts = [
        'trip_date'     => 'date',
        'is_round_trip' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function ($log) {
            if (!$log->rate_per_km && $log->organisation) {
                $log->rate_per_km = $log->organisation->mileage_rate ?? 0.23;
            }
            $log->total_deduction = round(($log->distance_km ?? 0) * ($log->rate_per_km ?? 0.23), 2);
        });
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
