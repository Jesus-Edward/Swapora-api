<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->name),
            'email' => Str::lower(trim((string) $this->email)),
            'city' => trim((string) $this->city),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore(
                    $this->user()->id
                ),
            ],

            'bio' => [
                'nullable',
                'string',
                'max:250',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
            ],

            'state_id' => [
                'nullable',
                'integer',
                'exists:states,id',
            ],

            'city' => [
                'nullable',
                'string',
                'max:100',
            ],

            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }
}