<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property string $description
 * @property float|int $quantity
 * @property float|int $unit_price
 * @property int $btw_percentage
 * @property float|int $line_total
 * @property-read Order|null $order
 * @property-read Product|null $product
 */
class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'description', 'quantity', 'unit_price', 'btw_percentage', 'line_total',
    ];

    protected static function booted(): void
    {
        static::saving(function ($item) {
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
            $item->order?->recalculateTotals();
        });

        static::deleted(function ($item) {
            $item->order?->recalculateTotals();
        });
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
