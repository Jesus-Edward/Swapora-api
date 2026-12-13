<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cash_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'message' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'items' => [
                'nullable',
                'array',
            ],

            'items.*.source_listing_id' => [
                'nullable',
                'integer',
                'exists:listings,id',
            ],

            'items.*.title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'items.*.description' => [
                'nullable',
                'string',
            ],

            'items.*.condition' => [
                'nullable',
                Rule::in([
                    'new',
                    'like_new',
                    'good',
                    'fair',
                    'poor',
                ]),
            ],

            'items.*.estimated_value' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'items.*.images' => [
                'nullable',
                'array',
                'min:1',
            ],

            'items.*.images.*' => [
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function withValidator(mixed $validator): void
    {
        $validator->after(function ($validator) {
            $cashAmount = (float) $this->input('cash_amount', 0);
            $items = $this->all()['items'] ?? [];

            // An offer must contain cash or at least one item.
            if ($cashAmount <= 0 && empty($items)) {
                $validator->errors()->add(
                    'offer',
                    'An offer must contain a positive cash amount or at least one item.'
                );
            }

            if (! is_array($items)) {
                return;
            }

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $sourceListingId = $item['source_listing_id'] ?? null;

                $isExistingListing = ! empty($sourceListingId);

                if ($isExistingListing) {
                    // Existing listings must not contain personal-item fields.
                    $personalFields = [
                        'title',
                        'description',
                        'condition',
                        'estimated_value',
                        'images',
                    ];

                    foreach ($personalFields as $field) {
                        if (
                            array_key_exists($field, $item) &&
                            $item[$field] !== null &&
                            $item[$field] !== ''
                        ) {
                            $validator->errors()->add(
                                "items.{$index}.{$field}",
                                "This field is not allowed when offering an existing listing."
                            );
                        }
                    }

                    continue;
                }

                // Personal items require their own details.
                if (empty($item['title'])) {
                    $validator->errors()->add(
                        "items.{$index}.title",
                        'A title is required for a personal item.'
                    );
                }

                if (empty($item['description'])) {
                    $validator->errors()->add(
                        "items.{$index}.description",
                        'A description is required for a personal item.'
                    );
                }

                if (empty($item['condition'])) {
                    $validator->errors()->add(
                        "items.{$index}.condition",
                        'A condition is required for a personal item.'
                    );
                }

                if (
                    ! isset($item['estimated_value']) ||
                    ! is_numeric($item['estimated_value']) ||
                    (float) $item['estimated_value'] <= 0
                ) {
                    $validator->errors()->add(
                        "items.{$index}.estimated_value",
                        'A positive estimated value is required for a personal item.'
                    );
                }

                if (
                    ! isset($item['images']) ||
                    ! is_array($item['images']) ||
                    count($item['images']) < 1
                ) {
                    $validator->errors()->add(
                        "items.{$index}.images",
                        'At least one image is required for a personal item.'
                    );
                }
            }
        });
    }
}

