<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Support\Revenue;
use App\Models\Order;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class OrdersChart extends ChartWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function getHeading(): string
    {
        return __('filament.charts.orders_chart_heading');
    }

    protected function getData(): array
    {
        // Order count by creation date; revenue by payment date (paid orders only).
        $counts = Revenue::dailySeries(Order::query(), 'created_at');
        $revenues = Revenue::dailySeries(Revenue::paidOrders(), 'paid_at', 7, 'total_amount');

        $dates = array_map(fn (string $date) => Carbon::parse($date)->format('d M'), array_keys($counts));

        return [
            'datasets' => [
                [
                    'label' => __('filament.charts.orders_count'),
                    'data' => array_values($counts),
                    'backgroundColor' => 'rgba(249, 115, 22, 0.2)',
                    'borderColor' => 'rgba(249, 115, 22, 1)',
                    'borderWidth' => 2,
                    'tension' => 0.4,
                    'fill' => true,
                ],
                [
                    'label' => __('filament.charts.revenue'),
                    'data' => array_map(fn ($rev) => round($rev / 1000, 0), array_values($revenues)),
                    'backgroundColor' => 'rgba(16, 185, 129, 0.2)',
                    'borderColor' => 'rgba(16, 185, 129, 1)',
                    'borderWidth' => 2,
                    'tension' => 0.4,
                    'fill' => true,
                ],
            ],
            'labels' => $dates,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'color' => 'rgba(0, 0, 0, 0.05)',
                    ],
                ],
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                ],
            ],
        ];
    }
}
