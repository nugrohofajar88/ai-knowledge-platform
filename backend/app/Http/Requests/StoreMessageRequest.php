<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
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
            'content' => ['required', 'string'],
            'model' => ['nullable', 'string', 'in:flash,pro'],
            'document_ids' => ['nullable', 'array'],
            'document_ids.*' => ['integer'],
        ];
    }
}
