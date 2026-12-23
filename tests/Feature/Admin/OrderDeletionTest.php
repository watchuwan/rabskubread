<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_order_cannot_be_deleted(): void
    {
        foreach (['pending', 'processing', 'shipped', 'completed'] as $status) {
            $order = Order::factory()->create(['status' => $status]);

            $order->delete();

            $this->assertNull($order->fresh()->deleted_at, "{$status} order must not be deletable");
        }
    }

    public function test_cancelled_or_refunded_order_can_be_deleted(): void
    {
        foreach (['cancelled', 'refunded'] as $status) {
            $order = Order::factory()->create(['status' => $status]);

            $order->delete();

            $this->assertSoftDeleted('orders', ['id' => $order->id]);
        }
    }

    public function test_policy_hides_delete_for_active_orders(): void
    {
        // super_admin bypasses policies via Shield's Gate::before, so test a role-based user.
        \Spatie\Permission\Models\Permission::findOrCreate('Delete:Order', 'web');
        $admin = User::factory()->create();
        $admin->givePermissionTo('Delete:Order');

        $this->assertFalse($admin->can('delete', Order::factory()->create(['status' => 'pending'])));
        $this->assertTrue($admin->can('delete', Order::factory()->create(['status' => 'cancelled'])));
    }
}
