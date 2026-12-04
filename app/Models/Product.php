<?php

namespace App\Models;

use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\Auditable;

/**
 * @property int $id
 * @property int $organisation_id
 * @property string $name
 * @property string|null $description
 * @property float|string|null $unit_price
 * @property int $btw_percentage
 */
class Product extends Model
{
    use CrudTrait, BelongsToOrganisation, Auditable;

    protected $fillable = [
        'organisation_id', 'name', 'description', 'unit_price', 'btw_percentage',
    ];
}
