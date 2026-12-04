<?php

namespace App\Models;

use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property int|null $organisation_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $is_platform_admin
 * @property bool $is_organisation_admin
 * @property-read Organisation|null $organisation
 */
class User extends Authenticatable
{
    use CrudTrait;

    protected $fillable = [
        'organisation_id',
        'name',
        'email',
        'password',
        'is_platform_admin',
        'is_organisation_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at'     => 'datetime',
        'password'              => 'hashed',
        'is_platform_admin'     => 'boolean',
        'is_organisation_admin' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $model) {
            if (backpack_auth()->check()) {
                /** @var User|null $actor */
                $actor = backpack_user();

                if ($actor && $actor->isOrganisationAdmin()) {
                    $model->organisation_id = $actor->organisation_id;
                    $model->is_platform_admin = false;
                }
            }
        });
    }

    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    public function isOrganisationAdmin(): bool
    {
        return (bool) $this->is_organisation_admin && !$this->is_platform_admin && (bool) $this->organisation_id;
    }

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }
}
