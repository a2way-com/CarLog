<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CarQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'car_id' => ['required', 'integer', 'exists:cars,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'car_id.required' => 'Choose a car.',
            'car_id.exists' => 'That car does not exist.',
        ];
    }
}
