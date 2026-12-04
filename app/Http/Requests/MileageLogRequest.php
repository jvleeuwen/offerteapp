<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MileageLogRequest extends FormRequest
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
            'order_id' => [
                'nullable',
                Rule::exists('orders', 'id')->where(function ($query) use ($orgId) {
                    if ($orgId) {
                        $query->where('organisation_id', $orgId);
                    }
                }),
            ],
            'trip_date'     => 'required|date',
            'from_address'  => 'required|string|max:255',
            'to_address'    => 'required|string|max:255',
            'distance_km'   => 'required|numeric|min:0',
            'rate_per_km'   => 'required|numeric|min:0',
            'is_round_trip' => 'boolean',
            'notes'         => 'nullable|string|max:255',
        ];
    }
}
