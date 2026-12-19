<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Extra tests for Search Must 1-4: special characters, several words, limits and paging. */
class SearchRobustnessTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_percent_and_underscore_are_not_wildcards(): void
    {
        foreach (['%', '_'] as $text) {
            $this->get(route('search.index', ['q' => $text]))
                ->assertOk()
                ->assertSee('No products match your search.')
                ->assertDontSee('Kapeng Barako 250g');
        }
    }

    public function test_every_word_of_the_search_must_match(): void
    {
        // "barako" is in the name and "Batangas" is in the description of the same product.
        $this->get(route('search.index', ['q' => 'barako batangas']))
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Benguet Arabica 250g');

        $this->get(route('search.index', ['q' => 'barako cebu']))
            ->assertSee('No products match your search.');
    }

    public function test_search_is_not_case_sensitive_and_ignores_extra_spaces(): void
    {
        $this->get(route('search.index', ['q' => '  BARAKO   ']))
            ->assertSee('Kapeng Barako 250g');
    }

    public function test_prices_above_the_limit_are_rejected(): void
    {
        $this->get(route('search.index', ['min_price' => 100000000]))->assertSessionHasErrors('min_price');
        $this->get(route('search.index', ['max_price' => 100000000]))->assertSessionHasErrors('max_price');
    }

    public function test_pagination_links_keep_the_filters(): void
    {
        Product::create([
            'category_id' => Category::first()->id, 'name' => 'Thirteenth Item', 'slug' => 'thirteenth-item',
            'price' => 5, 'stock' => 1, 'is_active' => true,
        ]);

        // 13 products, 12 per page, so there is a page 2
        $response = $this->get(route('search.index', ['sort' => 'price_asc', 'min_price' => 1]))->assertOk();

        $response->assertSee('page=2', false);
        $response->assertSee('sort=price_asc', false);
        $response->assertSee('min_price=1', false);
    }
}
