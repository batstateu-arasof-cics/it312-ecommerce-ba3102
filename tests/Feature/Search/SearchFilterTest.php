<?php

namespace Tests\Feature\Search;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the search filters and sorting.
 * Uses the seeded products: Coffee (220, 280, 450), Snacks (150, 120, 90),
 * Home (380, 520, 300), Apparel (1500, 650, 480).
 */
class SearchFilterTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_keyword_search_still_works(): void
    {
        $this->get(route('search.index', ['q' => 'Barako']))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Tablea Chocolate 200g');
    }

    public function test_category_filter_only_shows_products_of_that_category(): void
    {
        $coffee = Category::where('slug', 'coffee')->first();

        $this->get(route('search.index', ['category_id' => $coffee->id]))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertSee('Benguet Arabica 250g')
            ->assertDontSee('Tablea Chocolate 200g')
            ->assertDontSee('Barong Tagalog Polo');
    }

    public function test_category_filter_includes_sub_categories(): void
    {
        $coffee = Category::where('slug', 'coffee')->first();
        $sub = Category::create(['name' => 'Instant Coffee', 'slug' => 'instant-coffee', 'parent_id' => $coffee->id]);
        Product::create([
            'category_id' => $sub->id, 'name' => 'Instant 3in1', 'slug' => 'instant-3in1',
            'price' => 10, 'stock' => 5, 'is_active' => true,
        ]);

        $this->get(route('search.index', ['category_id' => $coffee->id]))
            ->assertSee('Instant 3in1')
            ->assertSee('Kapeng Barako 250g');
    }

    public function test_price_range_filter(): void
    {
        $this->get(route('search.index', ['min_price' => 100, 'max_price' => 300]))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')   // 220
            ->assertSee('Dried Mangoes 200g')   // 120
            ->assertDontSee('Panutsa 10pcs')    // 90, too cheap
            ->assertDontSee('Barong Tagalog Polo'); // 1500, too expensive
    }

    public function test_min_price_only_and_max_price_only(): void
    {
        $this->get(route('search.index', ['min_price' => 1000]))
            ->assertSee('Barong Tagalog Polo')
            ->assertDontSee('Kapeng Barako 250g');

        $this->get(route('search.index', ['max_price' => 100]))
            ->assertSee('Panutsa 10pcs')
            ->assertDontSee('Kapeng Barako 250g');
    }

    public function test_sort_price_low_to_high(): void
    {
        $this->get(route('search.index', ['sort' => 'price_asc']))
            ->assertSeeInOrder(['Panutsa 10pcs', 'Dried Mangoes 200g', 'Tablea Chocolate 200g', 'Barong Tagalog Polo']);
    }

    public function test_sort_price_high_to_low(): void
    {
        $this->get(route('search.index', ['sort' => 'price_desc']))
            ->assertSeeInOrder(['Barong Tagalog Polo', 'Inabel Scarf', 'Rattan Fruit Basket', 'Panutsa 10pcs']);
    }

    public function test_sort_newest_first(): void
    {
        $product = Product::create([
            'category_id' => Category::first()->id, 'name' => 'Brand New Item', 'slug' => 'brand-new-item',
            'price' => 99, 'stock' => 5, 'is_active' => true,
        ]);
        // created_at is not fillable, so set it with a direct query
        Product::whereKey($product->id)->update(['created_at' => now()->addDay()]);

        $this->get(route('search.index', ['sort' => 'newest']))
            ->assertSeeInOrder(['Brand New Item', 'Bayong Tote Bag'])
            ->assertDontSee('Kapeng Barako 250g'); // oldest product, pushed to page 2
    }

    public function test_filters_can_be_combined(): void
    {
        $coffee = Category::where('slug', 'coffee')->first();

        $this->get(route('search.index', [
            'q' => '250g',
            'category_id' => $coffee->id,
            'max_price' => 300,
            'sort' => 'price_desc',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Benguet Arabica 250g', 'Kapeng Barako 250g'])
            ->assertDontSee('Sagada Coffee 500g')   // not a "250g" match and over the max price
            ->assertDontSee('Tablea Chocolate 200g'); // other category
    }

    public function test_inactive_products_are_never_found(): void
    {
        Product::where('name', 'Kapeng Barako 250g')->update(['is_active' => false]);

        $this->get(route('search.index', ['q' => 'Barako', 'min_price' => 1]))
            ->assertDontSee('Kapeng Barako 250g');
    }

    public function test_filter_inputs_keep_their_values(): void
    {
        $coffee = Category::where('slug', 'coffee')->first();

        $response = $this->get(route('search.index', [
            'q' => 'kape',
            'category_id' => $coffee->id,
            'min_price' => 100,
            'max_price' => 500,
            'sort' => 'price_desc',
        ]))->assertOk();

        $response->assertSee('value="kape"', false);
        $response->assertSee('name="min_price" min="0" step="0.01" value="100"', false);
        $response->assertSee('name="max_price" min="0" step="0.01" value="500"', false);
        $response->assertSee('<option value="'.$coffee->id.'" selected', false);
        $response->assertSee('<option value="price_desc" selected', false);
    }

    public function test_max_price_lower_than_min_price_is_rejected(): void
    {
        $this->get(route('search.index', ['min_price' => 500, 'max_price' => 100]))
            ->assertRedirect(route('search.index'))
            ->assertSessionHasErrors('max_price');
    }

    public function test_empty_filter_fields_from_the_form_are_ignored(): void
    {
        $this->get(route('search.index', ['q' => '', 'category_id' => '', 'min_price' => '', 'max_price' => '300', 'sort' => 'newest']))
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertSee('Kapeng Barako 250g')
            ->assertDontSee('Barong Tagalog Polo');
    }

    public function test_invalid_inputs_are_rejected(): void
    {
        $this->get(route('search.index', ['sort' => 'cheapest']))->assertSessionHasErrors('sort');
        $this->get(route('search.index', ['category_id' => 9999]))->assertSessionHasErrors('category_id');
        $this->get(route('search.index', ['min_price' => 'abc']))->assertSessionHasErrors('min_price');
        $this->get(route('search.index', ['min_price' => -5]))->assertSessionHasErrors('min_price');
    }

    public function test_search_with_no_matches_shows_a_message(): void
    {
        $this->get(route('search.index', ['q' => 'zzzzzz']))
            ->assertOk()
            ->assertSee('No products match your search.');
    }
}
