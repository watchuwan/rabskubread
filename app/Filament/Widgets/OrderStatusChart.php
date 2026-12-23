<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class OrderStatusChart extends ChartWidget
{
    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 1;

    public function getHeading(): string
    {
        return __('filament.charts.order_status_heading');
    }

    /** status => [fill, border] */
    private const COLORS = [
        'pending' => ['rgba(245, 158, 11, 0.8)', 'rgba(245, 158, 11, 1)'],     // amber
        'processing' => ['rgba(59, 130, 246, 0.8)', 'rgba(59, 130, 246, 1)'],  // blue
        'shipped' => ['rgba(139, 92, 246, 0.8)', 'rgba(139, 92, 246, 1)'],     // purple
        'completed' => ['rgba(16, 185, 129, 0.8)', 'rgba(16, 185, 129, 1)'],   // green
        'cancelled' => ['rgba(239, 68, 68, 0.8)', 'rgba(239, 68, 68, 1)'],     // red
        'refunded' => ['rgba(107, 114, 128, 0.8)', 'rgba(107, 114, 128, 1)'],  // gray
    ];

    protected function getData(): array
    {
        $counts = Order::select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        // Fixed order, only statuses that actually have orders.
        $statuses = array_values(array_filter(
            array_keys(self::COLORS),
            fn (string $status) => ($counts[$status] ?? 0) > 0,
        ));

        return [
            'datasets' => [
                [
                    'label' => __('filament.charts.orders_count'),
                    'data' => array_map(fn ($status) => (int) $counts[$status], $statuses),
                    'backgroundColor' => array_map(fn ($status) => self::COLORS[$status][0], $statuses),
                    'borderColor' => array_map(fn ($status) => self::COLORS[$status][1], $statuses),
                    'borderWidth' => 1,
                ],
            ],
            'labels' => array_map(fn ($status) => __("filament.order_status.{$status}"), $statuses),
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
