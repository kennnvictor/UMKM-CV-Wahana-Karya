<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSearchLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('query'))) {
            $this->merge(['query' => trim($this->input('query'))]);
        }
    }

    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'min:1', 'max:200'],
            'category_filter' => ['sometimes', 'string', 'max:80', Rule::in(['all', 'laptop', 'desktop', 'networking', 'printer', 'server', 'accessories'])],
            'results_count' => ['sometimes', 'integer', 'min:0'],
            'timestamp' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
