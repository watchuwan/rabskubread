<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserSelfProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('super_admin');
        $this->actingAs($this->admin);
    }

    public function test_super_admin_cannot_deactivate_or_demote_themselves(): void
    {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldDisabled('is_active')
            ->assertFormFieldDisabled('roles')
            ->assertActionHidden(DeleteAction::class)
            ->set('data.is_active', false)
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $this->admin->fresh();
        $this->assertTrue((bool) $fresh->is_active);
        $this->assertTrue($fresh->hasRole('super_admin'));
    }

    public function test_super_admin_can_still_edit_other_users(): void
    {
        $other = User::factory()->create(['is_active' => true]);
        $other->assignRole('staff');

        Livewire::test(EditUser::class, ['record' => $other->getRouteKey()])
            ->assertFormFieldEnabled('is_active')
            ->assertFormFieldEnabled('roles')
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse((bool) $other->fresh()->is_active);
    }

    public function test_own_record_cannot_be_selected_for_bulk_delete(): void
    {
        $other = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('delete', $this->admin)
            ->callTableBulkAction('delete', [$this->admin, $other]);

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }
}
