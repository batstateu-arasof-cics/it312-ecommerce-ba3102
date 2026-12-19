<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tests for the admin product pages and image upload. */
class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@shop.test')->first();
    }

    private function customer(): User
    {
        return User::where('email', 'customer@shop.test')->first();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pili Nuts 100g',
            'category_id' => Category::where('slug', 'snacks')->first()->id,
            'description' => 'Roasted pili nuts from Bicol.',
            'price' => 180,
            'stock' => 40,
            'is_active' => 1,
        ], $overrides);
    }

    // ---- access ----

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->post(route('admin.products.store'), $this->validData())->assertRedirect(route('login'));
    }

    public function test_customers_are_forbidden(): void
    {
        $this->actingAs($this->customer())->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($this->customer())->post(route('admin.products.store'), $this->validData())->assertForbidden();
        $this->assertDatabaseMissing('products', ['name' => 'Pili Nuts 100g']);
    }

    // ---- list ----

    public function test_admin_sees_all_products_including_inactive(): void
    {
        Product::where('name', 'Kapeng Barako 250g')->update(['is_active' => false]);

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Kapeng Barako 250g')
            ->assertSee('Inactive')
            ->assertSee('Benguet Arabica 250g');
    }

    // ---- create ----

    public function test_admin_can_open_the_create_form(): void
    {
        $this->actingAs($this->admin())->get(route('admin.products.create'))->assertOk()->assertSee('New product');
    }

    public function test_admin_can_create_a_product_with_a_slug_from_the_name(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validData())
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name' => 'Pili Nuts 100g',
            'slug' => 'pili-nuts-100g',
            'price' => 180,
            'stock' => 40,
            'is_active' => 1,
        ]);

        $this->get(route('catalog.show', 'pili-nuts-100g'))->assertOk()->assertSee('Pili Nuts 100g');
    }

    public function test_duplicate_names_get_unique_slugs(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->validData());
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->validData());
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->validData());

        $this->assertSame(
            ['pili-nuts-100g', 'pili-nuts-100g-2', 'pili-nuts-100g-3'],
            Product::where('name', 'Pili Nuts 100g')->orderBy('id')->pluck('slug')->all()
        );
    }

    public function test_price_must_be_greater_than_zero(): void
    {
        foreach ([0, -5, 'free', ''] as $price) {
            $this->actingAs($this->admin())
                ->post(route('admin.products.store'), $this->validData(['price' => $price]))
                ->assertSessionHasErrors('price');
        }

        $this->assertDatabaseMissing('products', ['name' => 'Pili Nuts 100g']);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), [])
            ->assertSessionHasErrors(['name', 'category_id', 'price', 'stock']);

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validData(['category_id' => 9999]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validData(['stock' => -1]))
            ->assertSessionHasErrors('stock');
    }

    // ---- edit ----

    public function test_admin_can_edit_a_product(): void
    {
        $product = Product::where('name', 'Kapeng Barako 250g')->first();
        $stockBefore = $product->stock;

        $this->actingAs($this->admin())->get(route('admin.products.edit', $product))
            ->assertOk()->assertSee('Kapeng Barako 250g');

        $this->actingAs($this->admin())
            ->put(route('admin.products.update', $product), $this->validData([
                'name' => 'Kapeng Barako 500g',
                'price' => 400,
                'stock' => 9999, // should be ignored, only Inventory changes stock
            ]))
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Kapeng Barako 500g', $product->name);
        $this->assertSame('kapeng-barako-500g', $product->slug);
        $this->assertEquals(400, $product->price);
        $this->assertSame($stockBefore, $product->stock);
    }

    public function test_slug_stays_the_same_when_the_name_is_unchanged(): void
    {
        $product = Product::where('name', 'Kapeng Barako 250g')->first();
        $slug = $product->slug;

        $this->actingAs($this->admin())
            ->put(route('admin.products.update', $product), $this->validData(['name' => $product->name, 'price' => 230]))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame($slug, $product->fresh()->slug);
    }

    public function test_edit_validates_the_price(): void
    {
        $product = Product::first();

        $this->actingAs($this->admin())
            ->put(route('admin.products.update', $product), $this->validData(['price' => 0]))
            ->assertSessionHasErrors('price');
    }

    // ---- deactivate ----

    public function test_admin_can_deactivate_and_reactivate_a_product(): void
    {
        $product = Product::where('name', 'Kapeng Barako 250g')->first();

        $this->actingAs($this->admin())->patch(route('admin.products.toggle', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertFalse($product->fresh()->is_active);
        $this->get(route('catalog.show', $product))->assertNotFound();
        $this->get(route('catalog.index'))->assertDontSee('Kapeng Barako 250g');

        $this->actingAs($this->admin())->patch(route('admin.products.toggle', $product));
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_customers_cannot_deactivate_products(): void
    {
        $product = Product::first();

        $this->actingAs($this->customer())->patch(route('admin.products.toggle', $product))->assertForbidden();
        $this->assertTrue($product->fresh()->is_active);
    }

    // ---- image upload ----

    public function test_admin_can_upload_a_product_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validData([
                'image' => UploadedFile::fake()->image('pili.jpg', 600, 400),
            ]))
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'pili-nuts-100g')->first();
        $this->assertNotNull($product->image);
        $this->assertStringStartsWith('products/', $product->image);
        Storage::disk('public')->assertExists($product->image);
        $this->assertStringContainsString('/storage/'.$product->image, $product->imageUrl());
    }

    public function test_replacing_an_image_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $product = Product::first();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), $this->validData([
            'name' => $product->name,
            'image' => UploadedFile::fake()->image('first.png'),
        ]));
        $first = $product->fresh()->image;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), $this->validData([
            'name' => $product->name,
            'image' => UploadedFile::fake()->image('second.png'),
        ]));
        $second = $product->fresh()->image;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_only_images_up_to_2mb_are_accepted(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validData(['image' => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')]))
            ->assertSessionHasErrors('image');

        $this->actingAs($this->admin())
            ->post(route('admin.products.store'), $this->validData(['image' => UploadedFile::fake()->image('huge.jpg')->size(3000)]))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'Pili Nuts 100g']);
    }

    public function test_image_url_falls_back_to_a_placeholder(): void
    {
        $product = Product::first();
        $this->assertStringContainsString('placehold.co', $product->imageUrl());

        $product->image = 'https://example.com/a.jpg';
        $this->assertSame('https://example.com/a.jpg', $product->imageUrl());
    }
}
