<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Models\Address;
use App\Models\Customer;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AddressDefaultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    public function test_setting_default_in_address_resource_unsets_other_defaults(): void
    {
        $customer = Customer::factory()->create();
        $old = Address::factory()->default()->create(['customer_id' => $customer->id, 'phone' => '0811']);
        $new = Address::factory()->create(['customer_id' => $customer->id, 'phone' => '0812']);
        $otherCustomers = Address::factory()->default()->create(['phone' => '0813']);

        Livewire::test(EditAddress::class, ['record' => $new->getRouteKey()])
            ->fillForm(['is_default' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($new->fresh()->is_default);
        $this->assertFalse($old->fresh()->is_default);
        $this->assertTrue($otherCustomers->fresh()->is_default);
    }

    public function test_setting_default_in_relation_manager_unsets_other_defaults(): void
    {
        $customer = Customer::factory()->create(['phone' => '081234567890']);
        $old = Address::factory()->default()->create(['customer_id' => $customer->id, 'phone' => '0811']);
        $new = Address::factory()->create(['customer_id' => $customer->id, 'phone' => '0812']);

        Livewire::test(AddressesRelationManager::class, [
            'ownerRecord' => $customer,
            'pageClass' => EditCustomer::class,
        ])
            ->callAction(TestAction::make('edit')->table($new), data: ['is_default' => true])
            ->assertHasNoFormErrors();

        $this->assertTrue($new->fresh()->is_default);
        $this->assertFalse($old->fresh()->is_default);
    }
}
