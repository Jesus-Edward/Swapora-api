<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        /**
         * Run the database seeds.
         */
        $categories = [
            'Electronics' => [
                'Phones & Tablets',
                'Laptops & Computers',
                'TVs & Audio',
                'Cameras',
                'Gaming',
                'Accessories',
            ],

            'Fashion & Accessories' => [
                "Men's Fashion",
                "Women's Fashion",
                'Shoes',
                'Bags',
                'Watches',
                'Jewelry',
            ],

            'Home & Furniture' => [
                'Furniture',
                'Home Appliances',
                'Kitchenware',
                'Home Decor',
                'Bedding',
            ],

            'Vehicles & Accessories' => [
                'Cars',
                'Motorcycles',
                'Vehicle Parts',
                'Car Accessories',
            ],

            'Books & Education' => [
                'Textbooks',
                'Novels',
                'Educational Materials',
                'Stationery',
            ],

            'Baby & Kids' => [
                'Baby Clothing',
                'Toys',
                'Baby Gear',
                "Children's Furniture",
            ],

            'Sports & Outdoors' => [
                'Fitness Equipment',
                'Bicycles',
                'Camping',
                'Sports Gear',
            ],

            'Tools & Equipment' => [
                'Power Tools',
                'Hand Tools',
                'Industrial Equipment',
                'Gardening',
            ],
        ];

        foreach ($categories as $parentName => $children) {
            $parent = Category::updateOrCreate(
                ['slug' => generateUniqueSlug('Category', $parentName)],
                [
                    'parent_id' => null,
                    'name' => $parentName,
                    'is_active' => true,
                ]
            );

            foreach ($children as $childName) {
                Category::updateOrCreate(
                    ['slug' => generateUniqueSlug('Category', $childName)],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}

