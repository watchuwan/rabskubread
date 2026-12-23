<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Support\Revenue;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RevenueStats extends BaseWidget
{
    use HasWidgetShield;

    protected function getStats(): array
    {
        $today = Revenue::between(today(), now()->endOfDay());

        $thisMonth = Revenue::between(now()->startOfMonth(), now()->endOfMonth());

        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonth = Revenue::between($lastMonthStart, $lastMonthStart->copy()->endOfMonth());

        $growth = $lastMonth > 0 ? (($thisMonth - $lastMonth) / $lastMonth) * 100 : 0;

        $paidOrdersThisMonth = Revenue::paidCountBetween(now()->startOfMonth(), now()->endOfMonth());

        return [
            Stat::make('Today Revenue', 'Rp ' . number_format($today, 0, ',', '.'))
                ->description('Revenue hari ini')
                ->color('success'),

            Stat::make('This Month', 'Rp ' . number_format($thisMonth, 0, ',', '.'))
                ->description(number_format($growth, 1) . '% vs last month')
                ->color($growth >= 0 ? 'success' : 'danger'),

            Stat::make('Avg Order Value', 'Rp ' . number_format($thisMonth / max($paidOrdersThisMonth, 1), 0, ',', '.'))
                ->description('Average per paid order')
                ->color('info'),
        ];
    }
}
