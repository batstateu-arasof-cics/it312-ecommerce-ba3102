<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tests for the category page and the sidebar links. */
class CategoryPageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_category_page_lists_only_that_categorys_products(): void
    {
        $this->get(route('catalog.category', 'coffee'))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertSee('Benguet Arabica 250g')
            ->assertSee('Sagada Coffee 500g')
            ->assertDontSee('Tablea Chocolate 200g')
            ->assertDontSee('Barong Tagalog Polo');
    }

    public function test_category_page_is_reachable_by_slug_url(): void
    {
        $this->get('/categories/snacks')->assertOk()->assertSee('Tablea Chocolate 200g');
    }

    public function test_unknown_category_returns_404(): void
    {
        $this->get('/categories/does-not-exist')->assertNotFound();
    }

    public function test_category_page_hides_inactive_products(): void
    {
        Product::where('name', 'Kapeng Barako 250g')->update(['is_active' => false]);

        $this->get(route('catalog.category', 'coffee'))
            ->assertDontSee('Kapeng Barako 250g')
            ->assertSee('Benguet Arabica 250g');
    }

    public function test_category_page_includes_sub_category_products(): void
    {
        $coffee = Category::where('slug', 'coffee')->first();
        $sub = Category::create(['name' => 'Instant Coffee', 'slug' => 'instant-coffee', 'parent_id' => $coffee->id]);
        Product::create([
            'category_id' => $sub->id, 'name' => 'Instant 3in1', 'slug' => 'instant-3in1',
            'price' => 10, 'stock' => 5, 'is_active' => true,
        ]);

        $this->get(route('catalog.category', 'coffee'))->assertSee('Instant 3in1');
    }

    public function test_sidebar_links_to_every_category_page(): void
    {
        $response = $this->get(route('catalog.index'))->assertOk();

        foreach (Category::all() as $category) {
            $response->assertSee('href="'.route('catalog.category', $category).'"', false);
        }
    }

    public function test_category_page_is_paginated(): void
    {
        $coffee = Category::where('slug', 'coffee')->first();
        for ($i = 1; $i <= 12; $i++) {
            Product::create([
                'category_id' => $coffee->id, 'name' => "Extra Coffee $i", 'slug' => "extra-coffee-$i",
                'price' => 10, 'stock' => 1, 'is_active' => true,
            ]);
        }

        // 15 coffee products, 12 per page
        $this->get(route('catalog.category', 'coffee'))->assertSee('page=2', false);
        $this->get(route('catalog.category', ['category' => 'coffee', 'page' => 2]))->assertOk();
    }
}
