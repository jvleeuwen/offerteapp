<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) (backpack_user()?->is_super_admin ?? false);
    }

    public function rules(): array
    {
        $userId = $this->route('id');

        return [
            'organisation_id' => 'nullable|exists:organisations,id',
            'name'            => 'required|string|max:255',
            'email'           => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password'        => $userId ? 'nullable|string|min:8' : 'required|string|min:8',
            'is_super_admin'  => 'boolean',
        ];
    }
}
