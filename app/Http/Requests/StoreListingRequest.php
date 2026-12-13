<?php

namespace App\Http\Requests;

use App\Enums\ListingCondition;
use App\Enums\ListingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // return $this->user() !== null;
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
                'min:20',
                'max:10000',
            ],

            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where('is_active', true),
            ],

            'condition' => [
                'required',
                Rule::enum(ListingCondition::class),
            ],

            'listing_type' => [
                'required',
                Rule::enum(ListingType::class),
            ],

            'price' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:1',
                'required_unless:listing_type,barter',
                'prohibited_if:listing_type,barter',
            ],

            'estimated_value' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:1',
            ],

            'state_id' => [
                'nullable',
                'integer',
                'exists:states,id',
            ],

            'city' => [
                'nullable',
                'string'
            ],

            'images' => [
                'required',
                'array',
                'min:1',
                'max:8',
            ],

            'images.*' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'primary_image' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $images = $this->file('images', []);
                $primaryImage = $this->input('primary_image');

                if (
                    $primaryImage !== null &&
                    (int) $primaryImage >= count($images)
                ) {
                    $validator->errors()->add(
                        'primary_image',
                        'The selected primary image does not exist.'
                    );
                }

                if (
                    $this->filled('city_id') &&
                    ! $this->filled('state_id')
                ) {
                    $validator->errors()->add(
                        'state_id',
                        'A state is required when a city is selected.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'The selected category is unavailable.',
            'city_id.exists' => 'The selected city does not belong to the selected state.',
            'images.required' => 'Please upload at least one listing image.',
            'images.max' => 'You can upload a maximum of 8 images.',
            'images.*.image' => 'Every uploaded file must be an image.',
            'images.*.mimes' => 'Images must be JPG, JPEG, PNG or WEBP.',
            'images.*.max' => 'Each image must not exceed 5MB.',
        ];
    }
}
