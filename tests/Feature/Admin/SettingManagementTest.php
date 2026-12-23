<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Settings\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    public function test_renaming_key_forgets_cache_of_old_key(): void
    {
        $setting = Setting::create(['key' => 'old_key', 'value' => 'v1', 'type' => 'text', 'group' => 'general', 'label' => 'Old']);
        $this->assertSame('v1', Setting::get('old_key'));

        $setting->update(['key' => 'new_key']);

        $this->assertSame('fallback', Setting::get('old_key', 'fallback'));
        $this->assertSame('v1', Setting::get('new_key'));
    }

    public function test_theme_setting_can_be_edited(): void
    {
        $setting = Setting::create(['key' => 'theme_primary_color', 'value' => '#F59E0B', 'type' => 'text', 'group' => 'theme', 'label' => 'Primary']);

        Livewire::test(ManageSettings::class)
            ->callAction(TestAction::make('edit')->table($setting), data: ['label' => 'Warna Utama'])
            ->assertHasNoFormErrors();

        $this->assertSame('Warna Utama', $setting->fresh()->label);
        $this->assertSame('theme', $setting->fresh()->group);
    }
}
