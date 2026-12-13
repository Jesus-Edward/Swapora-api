<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_active_parent_categories_with_active_children(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $laterParent = Category::create([
            'name' => 'Later parent',
            'slug' => 'later-parent',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Category::create([
            'parent_id' => $laterParent->id,
            'name' => 'Later child',
            'slug' => 'later-child',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $firstParent = Category::create([
            'name' => 'First parent',
            'slug' => 'first-parent',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Category::create([
            'parent_id' => $firstParent->id,
            'name' => 'Visible child',
            'slug' => 'visible-child',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Category::create([
            'parent_id' => $firstParent->id,
            'name' => 'Hidden child',
            'slug' => 'hidden-child',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        Category::create([
            'name' => 'Hidden parent',
            'slug' => 'hidden-parent',
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/auth/categories')
            ->assertOk()
            ->assertJsonPath('message', 'Categories retrieved successfully.')
            ->assertJsonPath('data.0.name', 'First parent')
            ->assertJsonPath('data.0.children.0.name', 'Visible child')
            ->assertJsonPath('data.1.name', 'Later parent')
            ->assertJsonPath('data.1.children.0.name', 'Later child')
            ->assertJsonCount(2, 'data')
            ->assertJsonCount(1, 'data.0.children');
    }
}
