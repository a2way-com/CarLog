<?php

namespace App\Http\Requests;

use App\Models\Entry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EntryListRequest extends FormRequest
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
            'kind' => ['nullable', 'string', Rule::in(Entry::KINDS)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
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
            'kind.in' => 'Choose a valid record type.',
            'page.min' => 'The page must be at least 1.',
            'per_page.min' => 'The page size must be at least 1.',
            'per_page.max' => 'The page size may not be greater than 100.',
        ];
    }
}
