<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Traits\BelongsToOrganisation;
use App\Services\DistanceCalculator;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organisation_id
 * @property int|null $customer_id
 * @property int|null $quote_id
 * @property int|null $user_id
 * @property string $order_number
 * @property Carbon $order_date
 * @property PaymentMethod $payment_method
 * @property PaymentStatus $payment_status
 * @property float|string $subtotal
 * @property float|string $btw_total
 * @property float|string $total
 * @property string|null $notes
 * @property-read Organisation|null $organisation
 * @property-read Customer|null $customer
 * @property-read Quote|null $quote
 * @property-read User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, OrderItem> $items
 * @property-read MileageLog|null $mileageLog
 */
class Order extends Model
{
    use CrudTrait, BelongsToOrganisation;

    protected $fillable = [
        'organisation_id',
        'customer_id',
        'quote_id',
        'user_id',
        'order_number',
        'order_date',
        'payment_method',
        'payment_status',
        'subtotal',
        'btw_total',
        'total',
        'notes',
    ];

    protected $casts = [
        'order_date'     => 'date',
        'payment_method' => PaymentMethod::class,
        'payment_status' => PaymentStatus::class,
    ];

    protected static function booted(): void
    {
        static::creating(function ($order) {
            if (!$order->user_id && backpack_auth()->check()) {
                $order->user_id = backpack_user()->id;
            }
        });
    }

    public static function generateOrderNumber(?int $organisationId = null): string
    {
        $orgId = $organisationId ?? backpack_user()?->organisation_id;
        $org = $orgId ? Organisation::find($orgId) : null;

        $prefix = $org?->prefix
            ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $org->prefix))
            : ($org ? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $org->name), 0, 3)) : 'ORD');

        $year = date('Y');
        $datePart = date('Ymd');

        $countThisYear = static::withoutGlobalScopes()
            ->where('organisation_id', $orgId)
            ->whereYear('created_at', $year)
            ->count();

        $sequence = str_pad((string) ($countThisYear + 1), 4, '0', STR_PAD_LEFT);

        return "{$prefix}-ORD-{$datePart}-{$sequence}";
    }

    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $subtotal = $items->sum(fn (OrderItem $item) => $item->quantity * $item->unit_price);
        $btwTotal = $items->sum(fn (OrderItem $item) => ($item->quantity * $item->unit_price) * ($item->btw_percentage / 100));

        $this->updateQuietly([
            'subtotal'  => round($subtotal, 2),
            'btw_total' => round($btwTotal, 2),
            'total'     => round($subtotal + $btwTotal, 2),
        ]);
    }

    public function createAutomaticMileageIfEnabled(): void
    {
        $org = $this->organisation;
        $customer = $this->customer;

        if (!$org || !$org->auto_calculate_mileage || !$customer) {
            return;
        }

        if (MileageLog::withoutGlobalScopes()->where('order_id', $this->id)->exists()) {
            return;
        }

        $fromAddress = $org->full_address;
        $toAddress = trim(implode(', ', array_filter([
            $customer->address,
            trim($customer->postal_code . ' ' . $customer->city),
        ])));

        if (!$fromAddress || !$toAddress) {
            return;
        }

        $km = DistanceCalculator::calculateKm($fromAddress, $toAddress, true) ?? 0;

        MileageLog::create([
            'organisation_id' => $org->id,
            'order_id'        => $this->id,
            'customer_id'     => $customer->id,
            'trip_date'       => $this->order_date->toDateString(),
            'from_address'    => $fromAddress,
            'to_address'      => $toAddress,
            'is_round_trip'   => true,
            'distance_km'     => $km,
            'rate_per_km'     => $org->mileage_rate ?? 0.23,
            'notes'           => 'Automatisch berekend bij order ' . $this->order_number,
        ]);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Quote, $this>
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasOne<MileageLog, $this>
     */
    public function mileageLog(): HasOne
    {
        return $this->hasOne(MileageLog::class);
    }
}
