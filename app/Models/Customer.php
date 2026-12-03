<?php

namespace App\Models;

use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToOrganisation;


class Customer extends Model
{
    use CrudTrait, BelongsToOrganisation;

    protected $fillable = [
        'organisation_id', 'company_name', 'contact_name', 'email', 'phone',
        'address', 'postal_code', 'city', 'btw_number',
    ];
}