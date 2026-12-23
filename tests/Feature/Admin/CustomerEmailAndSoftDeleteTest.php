<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerEmailAndSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    public function test_changing_customer_email_resets_verification(): void
    {
        $customer = Customer::factory()->create(['phone' => '081234567890', 'email' => 'lama@example.com', 'email_verified_at' => now()->subDay()]);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['email' => 'baru@example.com'])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $customer->fresh();
        $this->assertSame('baru@example.com', $fresh->email);
        $this->assertNull($fresh->email_verified_at);
    }

    public function test_admin_can_explicitly_verify_new_email_in_same_save(): void
    {
        $customer = Customer::factory()->create(['phone' => '081234567890', 'email' => 'lama@example.com', 'email_verified_at' => null]);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['email' => 'baru@example.com', 'email_verified_at' => now()->toDateTimeString()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotNull($customer->fresh()->email_verified_at);
    }

    public function test_unchanged_email_keeps_verification(): void
    {
        $customer = Customer::factory()->create(['phone' => '081234567890', 'email_verified_at' => now()->subDay()]);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['name' => 'Nama Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotNull($customer->fresh()->email_verified_at);
    }

    public function test_trashed_records_can_be_listed_and_restored(): void
    {
        $product = Product::factory()->create();
        // Only cancelled/refunded orders may be deleted (see Order::isDeletable()).
        $order = Order::factory()->cancelled()->create();
        $customer = Customer::factory()->create();
        $product->delete();
        $order->delete();
        $customer->delete();

        foreach ([[ListProducts::class, $product], [ListOrders::class, $order], [ListCustomers::class, $customer]] as [$page, $record]) {
            Livewire::test($page)
                ->assertCanNotSeeTableRecords([$record])
                ->filterTable(TrashedFilter::class, false) // only trashed
                ->assertCanSeeTableRecords([$record])
                ->callAction(TestAction::make('restore')->table($record));

            $this->assertFalse($record->fresh()->trashed(), $page . ' restore');
        }
    }
}
