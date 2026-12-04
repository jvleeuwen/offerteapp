<?php

namespace App\Models;

use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Models\Traits\Auditable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $prefix
 * @property string|null $logo
 * @property string $primary_color
 * @property string $secondary_color
 * @property string|null $kvk_number
 * @property string|null $btw_number
 * @property bool $btw_exempt
 * @property bool $auto_calculate_mileage
 * @property float|string $mileage_rate
 * @property string|null $address
 * @property string|null $postal_code
 * @property string|null $city
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $quote_footer
 * @property-read string $full_address
 * @property-read string|null $logo_base64
 */
class Organisation extends Model
{
    use CrudTrait, Auditable;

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

    public function getLogoBase64Attribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }

        $cleanPath = ltrim((string) preg_replace('#^/?storage/#', '', $this->logo), '/');
        $possiblePaths = [
            Storage::disk('public')->path($cleanPath),
            Storage::disk('local')->path($cleanPath),
            public_path('storage/' . $cleanPath),
            storage_path('app/' . $cleanPath),
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path) && is_file($path)) {
                $type = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $mime = match ($type) {
                    'svg'        => 'image/svg+xml',
                    'jpg', 'jpeg'=> 'image/jpeg',
                    'png'        => 'image/png',
                    'gif'        => 'image/gif',
                    'webp'       => 'image/webp',
                    default      => 'image/png',
                };

                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
            }
        }

        return null;
    }
}
