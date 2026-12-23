<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use Filament\Actions\Testing\TestAction;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    private function orderWithItem(string $status, int $stock = 10, int $qty = 3): array
    {
        $product = Product::factory()->create(['stock' => $stock]);
        $order = Order::factory()->create(['status' => $status]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'price' => 10000,
            'subtotal' => 10000 * $qty,
        ]);

        return [$order, $product];
    }

    public function test_admin_cancelling_pending_order_restores_stock(): void
    {
        [$order, $product] = $this->orderWithItem('pending', stock: 10, qty: 3);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['status' => 'cancelled'])
            ->call('save')
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(13, $product->fresh()->stock);
    }

    public function test_status_options_are_limited_to_allowed_transitions(): void
    {
        [$order] = $this->orderWithItem('pending');

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertFormFieldExists('status', function ($field): bool {
                return array_keys($field->getOptions()) === ['pending', 'processing', 'cancelled'];
            });
    }

    public function test_invalid_transition_is_rejected(): void
    {
        [$order, $product] = $this->orderWithItem('pending', stock: 10);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['status' => 'completed'])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_pricing_and_timeline_fields_are_read_only(): void
    {
        [$order] = $this->orderWithItem('pending');
        $total = (float) $order->total_amount;

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->assertFormFieldDisabled('total_amount')
            ->assertFormFieldDisabled('subtotal')
            ->assertFormFieldDisabled('shipping_cost')
            ->assertFormFieldDisabled('voucher_discount')
            ->assertFormFieldDisabled('paid_at')
            ->assertFormFieldDisabled('cancelled_at')
            ->set('data.total_amount', 1)
            ->call('save');

        $this->assertEquals($total, (float) $order->fresh()->total_amount);
    }

    public function test_orders_cannot_be_created_from_admin(): void
    {
        $this->assertArrayNotHasKey('create', OrderResource::getPages());
        $this->assertFalse(OrderResource::canCreate());

        Livewire::test(ListOrders::class)->assertActionDoesNotExist('create');
    }

    public function test_address_options_limited_to_order_customer(): void
    {
        [$order] = $this->orderWithItem('pending');
        $own = Address::factory()->create(['customer_id' => $order->customer_id, 'label' => 'Rumah Sendiri']);
        $foreign = Address::factory()->create(['label' => 'Rumah Orang Lain']);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['address_id' => $foreign->id])
            ->call('save')
            ->assertHasFormErrors(['address_id']);

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->fillForm(['address_id' => $own->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($own->id, $order->fresh()->address_id);
    }

    public function test_customer_orders_relation_manager_is_read_only(): void
    {
        [$order] = $this->orderWithItem('pending');

        Livewire::test(OrdersRelationManager::class, [
            'ownerRecord' => $order->customer,
            'pageClass' => EditCustomer::class,
        ])
            ->assertCanSeeTableRecords([$order])
            ->assertActionDoesNotExist(TestAction::make('create')->table())
            ->assertActionDoesNotExist(TestAction::make('edit')->table($order))
            ->assertActionDoesNotExist(TestAction::make('delete')->table($order));
    }

    public function test_order_items_relation_manager_is_read_only(): void
    {
        [$order] = $this->orderWithItem('pending');
        $item = $order->items()->first();

        Livewire::test(ItemsRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => EditOrder::class,
        ])
            ->assertCanSeeTableRecords([$item])
            ->assertActionDoesNotExist(TestAction::make('create')->table())
            ->assertActionDoesNotExist(TestAction::make('edit')->table($item))
            ->assertActionDoesNotExist(TestAction::make('delete')->table($item));
    }
}
