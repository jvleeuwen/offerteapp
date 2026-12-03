<?php

namespace App\Models;

use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;

class Organisation extends Model
{
    use CrudTrait;

    protected $fillable = [
        'name', 'prefix', 'logo', 'primary_color', 'secondary_color',
        'kvk_number', 'btw_number', 'btw_exempt',
        'address', 'postal_code', 'city', 'email', 'phone', 'quote_footer',
    ];

    protected $casts = [
        'btw_exempt' => 'boolean',
    ];
}
