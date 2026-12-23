<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Support\Revenue;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    use HasWidgetShield;

    protected function getStats(): array
    {
        // Total Orders (Today vs Yesterday)
        $todayOrders = Order::whereDate('created_at', today())->count();
        $yesterdayOrders = Order::whereDate('created_at', today()->subDay())->count();
        $ordersChange = $yesterdayOrders > 0 ? round((($todayOrders - $yesterdayOrders) / $yesterdayOrders) * 100, 1) : 0;

        // Revenue (paid orders only, This Month vs Last Month)
        $thisMonthRevenue = Revenue::between(now()->startOfMonth(), now()->endOfMonth());
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthRevenue = Revenue::between($lastMonthStart, $lastMonthStart->copy()->endOfMonth());
        $revenueChange = $lastMonthRevenue > 0 ? round((($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1) : 0;

        // Total Customers
        $totalCustomers = Customer::count();
        $newCustomersThisWeek = Customer::whereDate('created_at', '>=', now()->subWeek())->count();

        // Total Products
        $totalProducts = Product::count();
        $lowStockProducts = Product::whereColumn('stock', '<=', 'low_stock_threshold')->count();

        // Real 7-day sparklines
        $ordersSeries = array_values(Revenue::dailySeries(Order::query(), 'created_at'));
        $revenueSeries = array_values(Revenue::dailySeries(Revenue::paidOrders(), 'paid_at', 7, 'total_amount'));
        $customersSeries = array_values(Revenue::dailySeries(Customer::query(), 'created_at'));

        return [
            Stat::make(__('filament.stats.orders_today'), number_format($todayOrders))
                ->description($ordersChange > 0 ? "+{$ordersChange}% " . __('filament.stats.from_yesterday') : "{$ordersChange}% " . __('filament.stats.from_yesterday'))
                ->descriptionIcon($ordersChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($ordersSeries)
                ->color($ordersChange >= 0 ? 'success' : 'danger'),

            Stat::make(__('filament.stats.revenue_this_month'), 'Rp ' . number_format($thisMonthRevenue, 0, ',', '.'))
                ->description($revenueChange > 0 ? "+{$revenueChange}% " . __('filament.stats.from_last_month') : "{$revenueChange}% " . __('filament.stats.from_last_month'))
                ->descriptionIcon($revenueChange >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->chart($revenueSeries)
                ->color($revenueChange >= 0 ? 'success' : 'danger'),

            Stat::make(__('filament.stats.total_customers'), number_format($totalCustomers))
                ->description("+{$newCustomersThisWeek} " . __('filament.stats.this_week'))
                ->descriptionIcon('heroicon-m-user-plus')
                ->chart($customersSeries)
                ->color('info'),

            Stat::make(__('filament.stats.total_products'), number_format($totalProducts))
                ->description($lowStockProducts . ' ' . __('filament.stats.low_stock'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStockProducts > 0 ? 'warning' : 'success'),
        ];
    }
}
