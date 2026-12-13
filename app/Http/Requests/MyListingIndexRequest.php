<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MyListingIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                Rule::in([
                    'draft',
                    'active',
                    'reserved',
                    'sold',
                    'archived',
                ]),
            ],

            'search' => ['nullable', 'string', 'max:255'],

            'sort' => [
                'nullable',
                Rule::in([
                    'latest',
                    'oldest',
                ]),
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],
        ];
    }
}