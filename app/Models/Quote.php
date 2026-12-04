<?php

namespace App\Models;

use App\Models\Traits\BelongsToOrganisation;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'quote_date' => 'date',
        'valid_until' => 'date',
        'accepted_at' => 'datetime',
    ];


    protected static function booted(): void
    {
        static::creating(function ($quote) {
            if (!$quote->user_id && backpack_auth()->check()) {
                $quote->user_id = backpack_user()->id;
            }
        });
    }
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    public function order(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Order::class);
    }


    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $subtotal = $items->sum(fn($item) => $item->quantity * $item->unit_price);
        $btwTotal = $items->sum(fn($item) => ($item->quantity * $item->unit_price) * ($item->btw_percentage / 100));

        $this->updateQuietly([
            'subtotal' => round($subtotal, 2),
            'btw_total' => round($btwTotal, 2),
            'total' => round($subtotal + $btwTotal, 2),
        ]);
    }

    public static function generateQuoteNumber(?int $organisationId = null): string
    {
        $orgId = $organisationId ?? backpack_user()?->organisation_id;
        $org = $orgId ? Organisation::find($orgId) : null;

        // Gebruik ingestelde prefix, of pak de eerste 3 letters van de organisatienaam
        $prefix = $org?->prefix
            ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $org->prefix))
            : ($org ? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $org->name), 0, 3)) : 'OFF');

        $year = date('Y');
        $datePart = date('Ymd'); // Verander naar date('Ym') voor alleen jaar+maand, of date('Y') voor alleen jaar

        // Tel hoeveel offertes deze organisatie dit jaar al heeft (zonder global scope)
        $countThisYear = static::withoutGlobalScopes()
            ->where('organisation_id', $orgId)
            ->whereYear('created_at', $year)
            ->count();

        $sequence = str_pad((string) ($countThisYear + 1), 4, '0', STR_PAD_LEFT);

        return "{$prefix}-{$datePart}-{$sequence}";
    }
}
