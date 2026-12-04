<?php

namespace App\Actions\Quotes;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QuoteStatus;
use App\Models\Order;
use App\Models\Quote;
use Illuminate\Support\Facades\DB;

class ConvertQuoteToOrderAction
{
    public function execute(Quote $quote): Order
    {
        if ($quote->order) {
            return $quote->order;
        }

        return DB::transaction(function () use ($quote) {
            $order = Order::create([
                'organisation_id' => $quote->organisation_id,
                'customer_id'     => $quote->customer_id,
                'quote_id'        => $quote->id,
                'order_number'    => Order::generateOrderNumber($quote->organisation_id),
                'order_date'      => now()->toDateString(),
                'payment_method'  => PaymentMethod::Overboeking,
                'payment_status'  => PaymentStatus::Open,
                'notes'           => $quote->notes,
            ]);

            $isBtwExempt = (bool) $quote->organisation?->btw_exempt;

            foreach ($quote->items as $item) {
                $order->items()->create([
                    'product_id'     => $item->product_id,
                    'description'    => $item->description,
                    'quantity'       => $item->quantity,
                    'unit_price'     => $item->unit_price,
                    'btw_percentage' => $isBtwExempt ? 0 : $item->btw_percentage,
                ]);
            }

            $order->recalculateTotals();
            $quote->update(['status' => QuoteStatus::Converted]);
            $order->createAutomaticMileageIfEnabled();

            return $order;
        });
    }
}
