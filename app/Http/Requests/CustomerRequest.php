<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return backpack_auth()->check();
    }

    public function rules(): array
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        return [
            'organisation_id' => $user?->isPlatformAdmin() ? 'required|exists:organisations,id' : 'nullable',
            'company_name'    => 'required|string|max:255',
            'contact_name'    => 'nullable|string|max:255',
            'email'           => 'nullable|email|max:255',
            'phone'           => 'nullable|string|max:50',
            'address'         => 'nullable|string|max:255',
            'postal_code'     => 'nullable|string|max:20',
            'city'            => 'nullable|string|max:100',
            'btw_number'      => 'nullable|string|max:50',
        ];
    }
}
