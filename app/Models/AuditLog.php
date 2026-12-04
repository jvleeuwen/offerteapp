<?php

namespace App\Models;

use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $organisation_id
 * @property int|null $user_id
 * @property string $event
 * @property string $auditable_type
 * @property int $auditable_id
 * @property string|null $subject_label
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip_address
 * @property-read User|null $user
 * @property-read Organisation|null $organisation
 */
class AuditLog extends Model
{
    use CrudTrait, BelongsToOrganisation;

    protected $fillable = [
        'organisation_id',
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'subject_label',
        'old_values',
        'new_values',
        'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getEventLabelAttribute(): string
    {
        return match ($this->event) {
            'created' => 'Aangemaakt',
            'updated' => 'Gewijzigd',
            'deleted' => 'Verwijderd',
            default   => $this->event,
        };
    }

    public function getModelLabelAttribute(): string
    {
        return match (class_basename($this->auditable_type)) {
            'Quote'        => 'Offerte',
            'Order'        => 'Order',
            'Customer'     => 'Klant',
            'Product'      => 'Product',
            'MileageLog'   => 'Kilometerregistratie',
            'Organisation' => 'Organisatie',
            default        => class_basename($this->auditable_type),
        };
    }
}
