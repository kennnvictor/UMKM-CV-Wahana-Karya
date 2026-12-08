<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'category' => ['sometimes', 'string', 'max:80', Rule::in(['all', 'laptop', 'desktop', 'networking', 'printer', 'server', 'accessories'])],
            'sort_by' => ['sometimes', 'string', Rule::in(['default', 'price_asc', 'price_desc', 'name_asc'])],
        ];
    }
}
