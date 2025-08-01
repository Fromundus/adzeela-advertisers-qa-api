<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaginationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // You can customize authorization if needed
    }

    public function rules(): array
    {
        return [
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'sortBy' => 'nullable|string',
            'sortDir' => 'nullable|string|in:asc,desc',
            'search' => 'nullable|string|max:255',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'page' => $this->input('page', 1),
            'per_page' => $this->input('per_page', 10),
            'sortBy' => $this->input('sortBy', 'id'),
            'sortDir' => $this->input('sortDir', 'asc'),
        ]);
    }
}
