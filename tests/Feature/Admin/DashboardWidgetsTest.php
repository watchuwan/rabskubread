<?php

namespace Tests\Feature\Admin;

use App\Filament\Widgets\CustomerGrowthChart;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\OrderStatusChart;
use App\Filament\Widgets\RevenueByCategoryChart;
use App\Filament\Widgets\RevenueStats;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopCustomersWidget;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 12));

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function invoke(object $widget, string $method): mixed
    {
        $ref = new \ReflectionMethod($widget, $method);

        return $ref->invoke($widget);
    }

    /** One paid order + noise that must not count as revenue. */
    private function seedOrders(?Customer $customer = null): void
    {
        $customer ??= Customer::factory()->create();
        $base = ['customer_id' => $customer->id];

        // counts: paid & processing, today
        Order::factory()->create($base + ['status' => 'processing', 'total_amount' => 100000, 'paid_at' => now(), 'created_at' => now()]);
        // does not count: pending/unpaid
        Order::factory()->create($base + ['status' => 'pending', 'total_amount' => 7000, 'paid_at' => null, 'created_at' => now()]);
        // does not count: cancelled (even though paid)
        Order::factory()->create($base + ['status' => 'cancelled', 'total_amount' => 9000, 'paid_at' => now(), 'created_at' => now()]);
        // does not count: refunded
        Order::factory()->create($base + ['status' => 'refunded', 'total_amount' => 11000, 'paid_at' => now(), 'created_at' => now()]);
        // does not count in "this month": same month LAST YEAR
        Order::factory()->create($base + ['status' => 'completed', 'total_amount' => 500000, 'paid_at' => now()->subYear(), 'created_at' => now()->subYear()]);
    }

    public function test_revenue_stats_only_count_paid_orders_of_current_year(): void
    {
        $this->seedOrders();

        $stats = $this->invoke(new RevenueStats(), 'getStats');

        $this->assertSame('Rp 100.000', $stats[0]->getValue());
        $this->assertSame('Rp 100.000', $stats[1]->getValue());
    }

    public function test_stats_overview_revenue_is_paid_only_and_has_no_random_sparkline(): void
    {
        $this->seedOrders();

        $first = $this->invoke(new StatsOverview(), 'getStats');
        $second = $this->invoke(new StatsOverview(), 'getStats');

        $this->assertSame('Rp 100.000', $first[1]->getValue());

        foreach ($first as $i => $stat) {
            $this->assertSame($stat->getChart(), $second[$i]->getChart(), 'Sparkline must be deterministic');
        }
    }

    public function test_orders_chart_revenue_counts_only_paid_orders(): void
    {
        $this->seedOrders();

        $data = $this->invoke(new OrdersChart(), 'getData');
        $revenue = array_sum($data['datasets'][1]['data']);

        // shown in thousands
        $this->assertEquals(100, $revenue);
        $this->assertCount(7, $data['labels']);
    }

    public function test_top_customers_total_spent_counts_only_paid_orders(): void
    {
        $customer = Customer::factory()->create();
        $this->seedOrders($customer);

        $noPaidOrders = Customer::factory()->create();
        Order::factory()->create(['customer_id' => $noPaidOrders->id, 'status' => 'pending']);

        Livewire::test(TopCustomersWidget::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$customer])
            ->assertCanNotSeeTableRecords([$noPaidOrders])
            // 100.000 (this month) + 500.000 (last year); pending/cancelled/refunded excluded
            ->assertTableColumnStateSet('paid_total', 600000, $customer)
            ->assertTableColumnStateSet('orders_count', 2, $customer);
    }

    public function test_revenue_by_category_counts_only_paid_orders(): void
    {
        $category = Category::factory()->create(['name' => 'Roti Manis']);
        $product = Product::factory()->create(['category_id' => $category->id]);
        $paid = Order::factory()->create(['status' => 'completed', 'paid_at' => now()]);
        $pending = Order::factory()->create(['status' => 'pending', 'paid_at' => null]);

        foreach ([[$paid, 20000], [$pending, 99000]] as [$order, $subtotal]) {
            OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => $subtotal, 'subtotal' => $subtotal]);
        }

        $data = $this->invoke(new RevenueByCategoryChart(), 'getData');

        $this->assertEquals([20000], array_map('floatval', $data['datasets'][0]['data']));
        $this->assertSame(['Roti Manis'], $data['labels']);
    }

    public function test_customer_growth_chart_data_is_a_list(): void
    {
        Customer::factory()->create();

        $data = $this->invoke(new CustomerGrowthChart(), 'getData');

        $this->assertTrue(array_is_list($data['datasets'][0]['data']));
        $this->assertTrue(array_is_list($data['labels']));
        $this->assertSame(now()->format('M Y'), end($data['labels']));
    }

    public function test_order_status_chart_maps_colors_and_labels_per_status(): void
    {
        Order::factory()->create(['status' => 'shipped']);
        Order::factory()->create(['status' => 'refunded']);
        Order::factory()->count(2)->create(['status' => 'cancelled']);

        $data = $this->invoke(new OrderStatusChart(), 'getData');
        $labels = $data['labels'];
        $counts = $data['datasets'][0]['data'];
        $colors = $data['datasets'][0]['backgroundColor'];

        $this->assertCount(count($labels), $counts);
        $this->assertCount(count($labels), $colors);

        $cancelledIdx = array_search(__('filament.order_status.cancelled'), $labels, true);
        $this->assertNotFalse($cancelledIdx);
        $this->assertSame(2, (int) $counts[$cancelledIdx]);
        $this->assertSame('rgba(239, 68, 68, 0.8)', $colors[$cancelledIdx]);

        $this->assertContains(__('filament.order_status.shipped'), $labels);
        $this->assertContains(__('filament.order_status.refunded'), $labels);
        $this->assertNotContains('filament.order_status.shipped', $labels);
    }
}
