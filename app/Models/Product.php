<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
class Product extends Model

{
    use CrudTrait, BelongsToOrganisation;

    protected $fillable = [
        'organisation_id', 'name', 'description', 'unit_price', 'btw_percentage',
    ];
}