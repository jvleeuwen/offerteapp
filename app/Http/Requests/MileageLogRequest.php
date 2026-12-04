<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MileageLogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // only allow updates if the user is logged in
        return backpack_auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'trip_date'     => 'required|date',
            'from_address'  => 'required|string|max:255',
            'to_address'    => 'required|string|max:255',
            'distance_km'   => 'required|numeric|min:0',
            'rate_per_km'   => 'required|numeric|min:0',
            'is_round_trip' => 'boolean',
        ];
    }


    /**
     * Get the validation attributes that apply to the request.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            //
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        return [
            //
        ];
    }
}
