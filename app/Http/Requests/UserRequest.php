<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        return $user ? $user->isPlatformAdmin() : false;
    }

    public function rules(): array
    {
        $userId = $this->route('id');

        return [
            'organisation_id'   => 'nullable|exists:organisations,id',
            'name'              => 'required|string|max:255',
            'email'             => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password'          => $userId ? 'nullable|string|min:8' : 'required|string|min:8',
            'is_platform_admin' => 'boolean',
        ];
    }
}
