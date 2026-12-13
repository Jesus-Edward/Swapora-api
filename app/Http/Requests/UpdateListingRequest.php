<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
{
    return [
        'title' => ['sometimes', 'required', 'string', 'max:255'],

        'description' => ['sometimes', 'required', 'string'],

        'category_id' => [
            'sometimes',
            'required',
            'integer',
            'exists:categories,id',
        ],

        'condition' => [
            'sometimes',
            'required',
            Rule::in(['new', 'like_new', 'good', 'fair', 'poor']),
        ],

        'listing_type' => [
            'sometimes',
            'required',
            Rule::in(['sell', 'barter', 'both']),
        ],

        'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],

        'estimated_value' => [
            'sometimes',
            'nullable',
            'numeric',
            'min:0',
        ],

        'state_id' => [
            'sometimes',
            'nullable',
            'integer',
            'exists:states,id',
        ],

        // City is manually entered in the mobile app.
        'city' => ['sometimes', 'nullable', 'string', 'max:255'],

        // IDs of existing images the user wants to retain.
        'existing_images' => ['sometimes', 'array', 'max:8'],
        'existing_images.*' => ['required', 'integer', 'distinct'],

        // Newly selected image files.
        'images' => ['sometimes', 'array', 'max:8'],
        'images.*' => [
            'required',
            'image',
            'mimes:jpg,jpeg,png',
            'max:5120',
        ],

        // Format: existing:14 or new:0
        'primary_image' => [
            'sometimes',
            'string',
            'regex:/^(existing:\d+|new:\d+)$/',
        ],
    ];
}
}