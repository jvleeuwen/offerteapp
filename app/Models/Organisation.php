<?php

namespace App\Models;

use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;

class Organisation extends Model
{
    use CrudTrait;

    protected $fillable = [
        'name',
        'prefix',
        'logo',
        'primary_color',
        'secondary_color',
        'kvk_number',
        'btw_number',
        'btw_exempt',
        'auto_calculate_mileage',
        'mileage_rate',
        'address',
        'postal_code',
        'city',
        'email',
        'phone',
        'quote_footer',
    ];

    protected $casts = [
        'btw_exempt'             => 'boolean',
        'auto_calculate_mileage' => 'boolean',
        'mileage_rate'           => 'decimal:3',
    ];

    public function getFullAddressAttribute(): string
    {
        return trim(implode(', ', array_filter([
            $this->address,
            trim($this->postal_code . ' ' . $this->city),
        ])));
    }
}
