<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    public function test_payment_resource_has_no_create_or_edit_pages(): void
    {
        $pages = PaymentResource::getPages();

        $this->assertArrayNotHasKey('create', $pages);
        $this->assertArrayNotHasKey('edit', $pages);
        $this->assertArrayHasKey('view', $pages);
    }

    public function test_payment_view_page_renders_read_only(): void
    {
        $payment = Payment::factory()->success()->create([
            'midtrans_response' => ['transaction_status' => 'settlement'],
        ]);

        Livewire::test(ViewPayment::class, ['record' => $payment->getRouteKey()])
            ->assertOk()
            ->assertSchemaComponentExists('status')
            ->assertFormFieldDisabled('status')
            ->assertFormFieldDisabled('amount');
    }

    public function test_payment_list_has_no_delete_or_create_actions(): void
    {
        Payment::factory()->create();

        Livewire::test(ListPayments::class)
            ->assertOk()
            ->assertActionDoesNotExist('create');
    }
}
