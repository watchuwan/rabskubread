<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\ThemeCustomizer;
use App\Filament\Widgets\CustomerGrowthChart;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\OrderStatusChart;
use App\Filament\Widgets\RevenueByCategoryChart;
use App\Filament\Widgets\RevenueStats;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopCustomersWidget;
use App\Filament\Widgets\TopProducts;
use App\Models\OrderItem;
use App\Models\Promotion;
use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ShieldPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ShieldSeeder::makeRolesWithPermissions(json_encode(ShieldSeeder::rolesWithPermissions()));
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    public function test_staff_and_admin_staff_can_view_order_items_and_promotions(): void
    {
        foreach (['staff', 'admin_staff'] as $role) {
            $user = $this->userWithRole($role);
            $this->assertTrue($user->can('viewAny', OrderItem::class), "{$role} viewAny OrderItem");
            $this->assertTrue($user->can('viewAny', Promotion::class), "{$role} viewAny Promotion");
        }

        $this->assertTrue($this->userWithRole('admin_staff')->can('create', Promotion::class));
        $this->assertFalse($this->userWithRole('staff')->can('create', Promotion::class));
    }

    public function test_theme_customizer_requires_permission(): void
    {
        $this->userWithRole('staff');
        $this->assertFalse(ThemeCustomizer::canAccess());

        $this->userWithRole('admin_staff');
        $this->assertTrue(ThemeCustomizer::canAccess());

        $this->userWithRole('super_admin');
        $this->assertTrue(ThemeCustomizer::canAccess());
    }

    public function test_revenue_widgets_hidden_from_staff(): void
    {
        $revenue = [StatsOverview::class, RevenueStats::class, OrdersChart::class, RevenueByCategoryChart::class, TopCustomersWidget::class];
        $nonRevenue = [OrderStatusChart::class, TopProducts::class, CustomerGrowthChart::class];

        $this->userWithRole('staff');
        foreach ($revenue as $widget) {
            $this->assertFalse($widget::canView(), "staff must not see {$widget}");
        }
        foreach ($nonRevenue as $widget) {
            $this->assertTrue($widget::canView(), "staff should see {$widget}");
        }

        $this->userWithRole('admin_staff');
        foreach (array_merge($revenue, $nonRevenue) as $widget) {
            $this->assertTrue($widget::canView(), "admin_staff should see {$widget}");
        }
    }

    public function test_theme_customizer_rejects_invalid_hex_color(): void
    {
        $this->userWithRole('super_admin');

        Livewire::test(ThemeCustomizer::class)
            ->set('theme_primary_color', 'red; } body { display:none')
            ->call('save')
            ->assertHasErrors(['theme_primary_color']);

        $this->assertDatabaseMissing('settings', ['key' => 'theme_primary_color', 'value' => 'red; } body { display:none']);
    }
}
