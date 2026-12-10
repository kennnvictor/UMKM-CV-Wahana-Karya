<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskChatbotRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('text'))) {
            $this->merge(['text' => trim($this->input('text'))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'min:1', 'max:2000'],
            'session_id' => ['sometimes', 'nullable', 'string', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'text.required' => 'Pertanyaan tidak boleh kosong.',
            'text.min' => 'Pertanyaan tidak boleh kosong.',
            'text.max' => 'Pertanyaan maksimal 2000 karakter.',
            'session_id.string' => 'ID sesi harus berupa teks.',
            'session_id.max' => 'ID sesi maksimal 128 karakter.',
        ];
    }
}
