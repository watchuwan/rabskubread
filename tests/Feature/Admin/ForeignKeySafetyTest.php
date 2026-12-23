<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ForeignKeySafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    public function test_deleting_address_keeps_orders(): void
    {
        $order = Order::factory()->create();
        $address = Address::find($order->address_id);

        $address->delete();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'address_id' => null]);
    }

    public function test_deleting_category_with_products_is_blocked_at_model_level(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $result = $category->delete();

        $this->assertFalse($result);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertSame(1, Product::where('category_id', $category->id)->count());
    }

    public function test_deleting_category_with_only_trashed_products_is_blocked(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $product->delete();

        $this->assertFalse($category->delete());
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_deleting_empty_category_works(): void
    {
        $category = Category::factory()->create();
        $this->assertTrue($category->delete());
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_filament_delete_action_blocks_category_with_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        Livewire::test(ListCategories::class)
            ->callAction(TestAction::make('delete')->table($category))
            ->assertNotified(__('filament.category.has_products'));

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_filament_bulk_delete_blocks_category_with_products(): void
    {
        $withProducts = Category::factory()->create();
        Product::factory()->create(['category_id' => $withProducts->id]);
        $empty = Category::factory()->create();

        Livewire::test(ListCategories::class)
            ->selectTableRecords([$withProducts->id, $empty->id])
            ->callAction(TestAction::make('delete')->table()->bulk())
            ->assertNotified(__('filament.category.has_products'));

        $this->assertDatabaseHas('categories', ['id' => $withProducts->id]);
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }

    public function test_product_with_order_items_cannot_be_force_deleted(): void
    {
        $order = Order::factory()->create();
        $product = Product::factory()->create();
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 1000,
            'subtotal' => 1000,
        ]);

        $this->expectException(QueryException::class);
        $product->forceDelete();
    }
}
