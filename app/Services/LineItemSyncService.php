<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Quote;

class LineItemSyncService
{
    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function sync(Quote|Order $document, array $items): void
    {
        $isBtwExempt = (bool) $document->organisation?->btw_exempt;
        $document->items()->delete();

        foreach ($items as $item) {
            if (!empty($item['description'])) {
                $document->items()->create([
                    'product_id'     => !empty($item['product_id']) ? $item['product_id'] : null,
                    'description'    => $item['description'],
                    'quantity'       => $item['quantity'] ?? 1,
                    'unit_price'     => $item['unit_price'] ?? 0,
                    'btw_percentage' => $isBtwExempt ? 0 : ($item['btw_percentage'] ?? 21),
                ]);
            }
        }

        $document->recalculateTotals();
    }
}
