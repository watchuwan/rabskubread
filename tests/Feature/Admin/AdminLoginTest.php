<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\CustomLogin;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_failed_login_shows_error_on_email_field(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'password' => 'secret123']);

        Livewire::test(CustomLogin::class)
            ->fillForm(['email' => 'admin@example.com', 'password' => 'wrong-password'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_successful_login_updates_last_login_at(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'last_login_at' => null,
        ]);
        $admin->assignRole('super_admin');

        Livewire::test(CustomLogin::class)
            ->fillForm(['email' => 'admin@example.com', 'password' => 'secret123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_login_by_name_is_not_allowed(): void
    {
        $admin = User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'secret123']);
        $admin->assignRole('super_admin');

        Livewire::test(CustomLogin::class)
            ->fillForm(['email' => 'Budi', 'password' => 'secret123'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }

    public function test_admin_panel_has_no_public_registration_or_email_verification(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse($panel->hasRegistration());
        $this->assertFalse($panel->hasEmailVerification());
        $this->assertTrue($panel->hasLogin());
    }
}
