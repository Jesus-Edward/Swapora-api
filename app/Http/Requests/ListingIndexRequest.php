<?php

namespace App\Http\Requests;

use App\Enums\ListingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],

            'category_id' => [
                'nullable',
                'integer',
                'exists:categories,id',
            ],

            'state_id' => [
                'nullable',
                'integer',
                'exists:states,id',
            ],

            'city_id' => [
                'nullable',
                'integer',
                'exists:cities,id',
            ],

            'min_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'max_price' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:min_price',
            ],

            'condition' => [
                'nullable',
                Rule::in([
                    'new',
                    'like_new',
                    'good',
                    'fair',
                    'poor',
                ]),
            ],

            'listing_type' => [
                'nullable',
                Rule::in(array_column(ListingType::cases(), 'value')),
            ],

            'sort' => [
                'nullable',
                Rule::in([
                    'latest',
                    'oldest',
                    'price_low',
                    'price_high',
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