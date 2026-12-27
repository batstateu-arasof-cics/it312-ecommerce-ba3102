<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** @param array<string,int> $items product name => quantity */
    private function makeOrder(string $status, float $total, array $items, ?string $date = null): Order
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $total,
            'total' => $total,
        ]);

        foreach ($items as $name => $quantity) {
            $product = Product::where('name', $name)->first();
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $product->price,
            ]);
        }

        if ($date) {
            Order::whereKey($order->id)->update(['created_at' => $date.' 12:00:00']);
        }

        return $order;
    }

    public function test_guests_and_customers_cannot_open_admin_pages(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->get(route('admin.dashboard'))->assertRedirect();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.sales'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.export'))->assertForbidden();
    }

    public function test_dashboard_figures_match_the_orders(): void
    {
        $this->makeOrder(Order::PAID, 500, ['Kapeng Barako 250g' => 2]);
        $this->makeOrder(Order::PENDING, 300, ['Kapeng Barako 250g' => 1, 'Panutsa 10pcs' => 4]);
        $this->makeOrder(Order::CANCELLED, 999, ['Sagada Coffee 500g' => 9]);

        $summary = app(ReportServiceInterface::class)->salesSummary();

        // cancelled orders are not counted as sales
        $this->assertEquals(800, $summary['total_sales']);
        $this->assertSame(2, $summary['order_count']);
        $this->assertEquals(400, $summary['average_order_value']);

        // but they do show up in orders by status
        $this->assertSame(1, (int) $summary['orders_by_status']['paid']);
        $this->assertSame(1, (int) $summary['orders_by_status']['pending']);
        $this->assertSame(1, (int) $summary['orders_by_status']['cancelled']);

        // top products: most sold first, cancelled order excluded
        $top = $summary['top_products'];
        $this->assertCount(2, $top);
        $this->assertSame('Panutsa 10pcs', $top[0]->product_name);
        $this->assertEquals(4, $top[0]->qty_sold);
        $this->assertSame('Kapeng Barako 250g', $top[1]->product_name);
        $this->assertEquals(3, $top[1]->qty_sold);
    }

    public function test_top_products_shows_at_most_five(): void
    {
        $items = [];
        foreach (Product::orderBy('id')->take(6)->get() as $i => $product) {
            $items[$product->name] = $i + 1; // quantities 1 to 6
        }

        $this->makeOrder(Order::PAID, 100, $items);

        $top = app(ReportServiceInterface::class)->salesSummary()['top_products'];

        $this->assertCount(5, $top);
        $this->assertNotContains(array_key_first($items), $top->pluck('product_name')->all()); // quantity 1 is cut
    }

    public function test_report_filters_by_date_range(): void
    {
        $this->makeOrder(Order::PAID, 200, ['Kapeng Barako 250g' => 1], '2026-01-10');
        $this->makeOrder(Order::PAID, 300, ['Kapeng Barako 250g' => 1], '2026-02-10');

        $january = app(ReportServiceInterface::class)->salesSummary('2026-01-01', '2026-01-31');
        $this->assertEquals(200, $january['total_sales']);
        $this->assertSame(1, $january['order_count']);

        $admin = User::where('email', 'admin@shop.test')->first();
        $this->actingAs($admin)
            ->get(route('admin.reports.sales', ['from' => '2026-02-01', 'to' => '2026-02-28']))
            ->assertOk()
            ->assertSee('300.00');
    }

    public function test_report_rejects_a_range_that_ends_before_it_starts(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        $this->actingAs($admin)
            ->get(route('admin.reports.sales', ['from' => '2026-02-10', 'to' => '2026-02-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_admin_can_export_sales_report_as_csv(): void
    {
        $this->makeOrder(Order::PAID, 450, ['Kapeng Barako 250g' => 2], '2026-02-15');
        $admin = User::where('email', 'admin@shop.test')->first();

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['from' => '2026-02-01', 'to' => '2026-02-28']));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Total sales', $csv);
        $this->assertStringContainsString('450.00', $csv);
        $this->assertStringContainsString('Kapeng Barako 250g', $csv);
    }

    public function test_export_rejects_a_range_that_ends_before_it_starts(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', ['from' => '2026-02-10', 'to' => '2026-02-01']))
            ->assertSessionHasErrors('to');
    }
}
