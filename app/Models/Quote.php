<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organisation_id
 * @property int $customer_id
 * @property int|null $user_id
 * @property string $quote_number
 * @property Carbon $quote_date
 * @property Carbon|null $valid_until
 * @property QuoteStatus $status
 * @property float|string $subtotal
 * @property float|string $btw_total
 * @property float|string $total
 * @property string|null $notes
 * @property-read Organisation|null $organisation
 * @property-read Customer|null $customer
 * @property-read User|null $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, QuoteItem> $items
 * @property-read Order|null $order
 */
class Quote extends Model
{
    use CrudTrait, BelongsToOrganisation;

    protected $fillable = [
        'organisation_id',
        'customer_id',
        'user_id',
        'quote_number',
        'quote_date',
        'valid_until',
        'status',
        'subtotal',
        'btw_total',
        'total',
        'notes',
    ];

    protected $casts = [
        'quote_date'  => 'date',
        'valid_until' => 'date',
        'accepted_at' => 'datetime',
        'status'      => QuoteStatus::class,
    ];

    protected static function booted(): void
    {
        static::creating(function ($quote) {
            if (!$quote->user_id && backpack_auth()->check()) {
                $quote->user_id = backpack_user()->id;
            }
        });
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<QuoteItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    /**
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $subtotal = $items->sum(fn (QuoteItem $item) => $item->quantity * $item->unit_price);
        $btwTotal = $items->sum(fn (QuoteItem $item) => ($item->quantity * $item->unit_price) * ($item->btw_percentage / 100));

        $this->updateQuietly([
            'subtotal'  => round($subtotal, 2),
            'btw_total' => round($btwTotal, 2),
            'total'     => round($subtotal + $btwTotal, 2),
        ]);
    }

    public static function generateQuoteNumber(?int $organisationId = null): string
    {
        $orgId = $organisationId ?? backpack_user()?->organisation_id;
        $org = $orgId ? Organisation::find($orgId) : null;

        $prefix = $org?->prefix
            ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $org->prefix))
            : ($org ? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $org->name), 0, 3)) : 'OFF');

        $year = date('Y');
        $datePart = date('Ymd');

        $countThisYear = static::withoutGlobalScopes()
            ->where('organisation_id', $orgId)
            ->whereYear('created_at', $year)
            ->count();

        $sequence = str_pad((string) ($countThisYear + 1), 4, '0', STR_PAD_LEFT);

        return "{$prefix}-{$datePart}-{$sequence}";
    }
}
