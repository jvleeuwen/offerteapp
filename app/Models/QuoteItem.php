<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends Model
{
    protected $fillable = [
        'quote_id',
        'product_id',
        'description',
        'quantity',
        'unit_price',
        'btw_percentage',
        'line_total',
    ];

    protected static function booted(): void
    {
        static::saving(function ($item) {
            // If a product was picked and description/price are empty, fill from product
            if ($item->product_id && (!$item->description || $item->unit_price === null)) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $item->description = $item->description ?: $product->name;
                    $item->unit_price = $item->unit_price ?? ($product->unit_price ?? 0);
                    $item->btw_percentage = $item->btw_percentage ?? $product->btw_percentage;
                }
            }


            $item->line_total = round($item->quantity * $item->unit_price, 2);
        });

        static::saved(function ($item) {
            $item->quote?->recalculateTotals();
        });

        static::deleted(function ($item) {
            $item->quote?->recalculateTotals();
        });
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
