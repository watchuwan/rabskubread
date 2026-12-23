<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use Filament\Widgets\ChartWidget;

class CustomerGrowthChart extends ChartWidget
{
    protected ?string $heading = "Customer Growth";
    protected int|string|array $columnSpan = "full";
    protected ?string $maxHeight = "300px";

    protected function getData(): array
    {
        // Oldest month first; values() so Chart.js receives plain lists.
        $months = collect(range(11, 0))->map(fn (int $ago) => now()->startOfMonth()->subMonthsNoOverflow($ago));

        $data = $months->map(fn ($start) => Customer::whereBetween(
            "created_at",
            [$start, $start->copy()->endOfMonth()],
        )->count())->values();

        return [
            "datasets" => [
                [
                    "label" => "New Customers",
                    "data" => $data->toArray(),
                    "borderColor" => "rgb(59, 130, 246)",
                    "backgroundColor" => "rgba(59, 130, 246, 0.1)",
                ],
            ],
            "labels" => $months->map(fn ($start) => $start->format("M Y"))->values()->toArray(),
        ];
    }

    protected function getType(): string
    {
        return "line";
    }
}
