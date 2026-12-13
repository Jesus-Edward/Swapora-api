<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveTransactionDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->value === 'admin';
    }

    public function rules(): array
    {
        return [
            'resolution' => [
                'required',
                'string',
                'min:20',
                'max:5000',
            ],
        ];
    }
}
