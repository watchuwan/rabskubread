<?php

namespace Tests\Feature\Customer;

use App\Livewire\Customer\Address\AddressForm;
use App\Livewire\Customer\Profile\Profile;
use App\Models\Address;
use App\Models\Customer;
use App\Notifications\CustomerVerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_saved_when_customer_has_avatar(): void
    {
        $customer = Customer::factory()->create(['avatar' => 'avatars/foto.jpg']);
        $this->actingAs($customer, 'customer');

        Livewire::test(Profile::class)
            ->set('name', 'Nama Baru')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('Nama Baru', $customer->fresh()->name);
        $this->assertSame('avatars/foto.jpg', $customer->fresh()->avatar);
    }

    public function test_profile_email_must_be_unique(): void
    {
        $other = Customer::factory()->create();
        $customer = Customer::factory()->create();
        $this->actingAs($customer, 'customer');

        Livewire::test(Profile::class)
            ->set('email', $other->email)
            ->call('updateProfile')
            ->assertHasErrors(['email' => 'unique']);
    }

    public function test_changing_email_requires_reverification(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();
        $this->actingAs($customer, 'customer');

        Livewire::test(Profile::class)
            ->set('email', 'baru@example.com')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $customer->refresh();
        $this->assertSame('baru@example.com', $customer->email);
        $this->assertNull($customer->email_verified_at);
        Notification::assertSentTo($customer, CustomerVerifyEmailNotification::class);
    }

    public function test_saving_same_email_keeps_verification(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();
        $this->actingAs($customer, 'customer');

        Livewire::test(Profile::class)
            ->set('phone', '081234567890')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $this->assertNotNull($customer->fresh()->email_verified_at);
        Notification::assertNothingSent();
    }

    // ---- Address ----

    private function fillAddress($component)
    {
        return $component
            ->set('label', 'Rumah')
            ->set('street_address', 'Jl. Pahlawan 1')
            ->set('city_type', 'Kota')
            ->set('city', 'Ternate')
            ->set('district', 'Ternate Tengah')
            ->set('postal_code', '97711')
            ->set('phone', '081234567890');
    }

    public function test_first_address_becomes_default_automatically(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer, 'customer');

        $this->fillAddress(Livewire::test(AddressForm::class))
            ->set('is_default', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Address::where('customer_id', $customer->id)->first()->is_default);
    }

    public function test_unchecking_default_on_only_default_keeps_it_default(): void
    {
        $customer = Customer::factory()->create();
        $address = Address::factory()->default()->create(['customer_id' => $customer->id, 'city' => 'Kota Ternate']);
        Address::factory()->create(['customer_id' => $customer->id, 'city' => 'Kota Ternate']);
        $this->actingAs($customer, 'customer');

        $this->fillAddress(Livewire::test(AddressForm::class, ['address' => $address->id]))
            ->set('is_default', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Address::where('customer_id', $customer->id)->where('is_default', true)->count());
        $this->assertTrue($address->fresh()->is_default);
    }

    public function test_address_id_is_locked(): void
    {
        $customer = Customer::factory()->create();
        $address = Address::factory()->create(['customer_id' => $customer->id, 'city' => 'Kota Ternate']);
        $this->actingAs($customer, 'customer');

        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        Livewire::test(AddressForm::class, ['address' => $address->id])->set('addressId', 999);
    }
}
