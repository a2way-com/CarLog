<?php

namespace App\Http\Requests;

use App\Models\Entry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $this->merge(['note' => trim($this->input('note'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'car_id' => [
                $this->route('entry') === null ? 'required' : 'nullable',
                'integer',
                'exists:cars,id',
            ],
            'kind' => ['required', 'string', Rule::in(Entry::KINDS)],
            'date' => ['required', 'date_format:Y-m-d'],
            'odometer' => ['nullable', 'integer', 'min:0', 'max:9999999', 'required_if:kind,'.Entry::KIND_REFUEL],
            'litres' => ['nullable', 'numeric', 'gt:0', 'max:999', 'required_if:kind,'.Entry::KIND_REFUEL],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_if:kind,'.Entry::KIND_REFUEL],
            'full_tank' => ['nullable', 'boolean'],
            'pressure' => ['nullable', 'numeric', 'gt:0', 'max:1500'],
            'note' => ['nullable', 'string', 'max:500'],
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
            'date.date_format' => 'Enter a valid date.',
            'odometer.required_if' => 'Enter the odometer reading.',
            'odometer.integer' => 'The odometer must be a whole number.',
            'litres.required_if' => 'Enter how many litres you filled.',
            'litres.gt' => 'Litres must be greater than zero.',
            'cost.required_if' => 'Enter the total cost.',
            'cost.min' => 'Cost cannot be negative.',
            'pressure.gt' => 'Pressure must be greater than zero.',
            'note.max' => 'Keep the note under 500 characters.',
        ];
    }
}
