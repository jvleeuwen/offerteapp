<?php

namespace App\Models;

use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\Auditable;

/**
 * @property int $id
 * @property int $organisation_id
 * @property string $company_name
 * @property string|null $contact_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $postal_code
 * @property string|null $city
 * @property string|null $btw_number
 * @property-read string $full_address
 */
class Customer extends Model
{
    use CrudTrait, BelongsToOrganisation, Auditable;

    protected $fillable = [
        'organisation_id', 'company_name', 'contact_name', 'email', 'phone',
        'address', 'postal_code', 'city', 'btw_number',
    ];

    public function getFullAddressAttribute(): string
    {
        return trim(implode(', ', array_filter([
            $this->address,
            trim($this->postal_code . ' ' . $this->city),
        ])));
    }
}
