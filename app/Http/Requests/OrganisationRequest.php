<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return backpack_auth()->check();
    }

    public function rules(): array
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();
        $orgId = $this->route('id') ?? (!$user?->isPlatformAdmin() ? $user?->organisation_id : null);

        return [
            'name'   => 'required|string|max:255',
            'prefix' => [
                'nullable',
                'string',
                'max:10',
                'regex:/^[A-Za-z0-9\-]+$/',
                Rule::unique('organisations', 'prefix')->ignore($orgId),
            ],
            'email' => 'nullable|email|max:255',
            'logo'  => request()->hasFile('logo')
                ? 'file|mimes:jpg,jpeg,png,gif,webp,svg|max:10240'
                : 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'prefix.regex'  => 'De prefix mag alleen letters, cijfers en koppeltekens (-) bevatten.',
            'prefix.unique' => 'Deze offerte-prefix is al in gebruik door een andere organisatie.',
        ];
    }
}
