<?php

namespace App\Http\Requests;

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
        $orgId = ($user && $user->isPlatformAdmin())
            ? ($this->input('organisation_id') ?? $user->organisation_id)
            : $user?->organisation_id;

        return [
            'organisation_id' => ($user && $user->isPlatformAdmin()) ? 'required|exists:organisations,id' : 'nullable',
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(function ($query) use ($orgId) {
                    if ($orgId) {
                        $query->where('organisation_id', $orgId);
                    }
                }),
            ],
            'order_number' => 'required|string|max:255',
            'order_date' => 'required|date',
            'payment_method' => 'required|in:tikkie,pin,contant,overboeking',
            'payment_status' => 'required|in:paid,open',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.btw_percentage' => 'nullable|in:0,9,21',
        ];
    }
}
