<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    public function test_csv_cells_are_escaped_against_formula_injection(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", OrdersTable::escapeCsvCell('=HYPERLINK("x")'));
        $this->assertSame("'+1", OrdersTable::escapeCsvCell('+1'));
        $this->assertSame("'-1", OrdersTable::escapeCsvCell('-1'));
        $this->assertSame("'@SUM(A1)", OrdersTable::escapeCsvCell('@SUM(A1)'));
        $this->assertSame('Budi', OrdersTable::escapeCsvCell('Budi'));
        $this->assertSame('', OrdersTable::escapeCsvCell(null));
    }

    public function test_export_works_for_soft_deleted_customer_and_escapes_names(): void
    {
        $customer = Customer::factory()->create(['name' => '=cmd|calc']);
        $order = Order::factory()->create(['customer_id' => $customer->id]);
        $customer->delete();

        $rows = OrdersTable::csvRows(Order::query());

        $this->assertSame($order->order_number, $rows[1][0]);
        $this->assertSame("'=cmd|calc", $rows[1][1]);
    }

    public function test_export_action_downloads_csv(): void
    {
        $customer = Customer::factory()->create(['name' => 'Pelanggan Lama']);
        Order::factory()->create(['customer_id' => $customer->id]);
        $customer->delete();

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('export_excel')->table())
            ->assertFileDownloaded('orders-' . now()->format('Y-m-d') . '.csv');
    }
}
