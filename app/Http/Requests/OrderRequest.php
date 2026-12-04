<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return backpack_auth()->check();
    }

    public function rules(): array
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();
        $orgId = $user?->organisation_id;

        return [
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(function ($query) use ($orgId) {
                    if ($orgId) {
                        $query->where('organisation_id', $orgId);
                    }
                }),
            ],
            'order_number'           => 'required|string|max:255',
            'order_date'             => 'required|date',
            'payment_method'         => ['required', Rule::enum(PaymentMethod::class)],
            'payment_status'         => ['required', Rule::enum(PaymentStatus::class)],
            'items'                  => 'required|array|min:1',
            'items.*.description'    => 'required|string|max:255',
            'items.*.quantity'       => 'required|numeric|min:0.01',
            'items.*.unit_price'     => 'required|numeric|min:0',
            'items.*.btw_percentage' => 'nullable|in:0,9,21',
        ];
    }
}
