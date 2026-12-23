<?php

namespace App\Filament\Widgets\Support;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * Single definition of "revenue" for every dashboard widget:
 * an order counts once it has been paid (paid_at set) and was not
 * cancelled or refunded afterwards. Revenue periods use paid_at.
 */
final class Revenue
{
    public const EXCLUDED_STATUSES = [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED];

    public static function paidOrders(): Builder
    {
        return static::applyPaid(Order::query());
    }

    public static function applyPaid(Builder|QueryBuilder $query, string $table = 'orders'): Builder|QueryBuilder
    {
        return $query
            ->whereNotNull("{$table}.paid_at")
            ->whereNotIn("{$table}.status", self::EXCLUDED_STATUSES);
    }

    public static function between(Carbon $from, Carbon $to): float
    {
        return (float) static::paidOrders()
            ->whereBetween('paid_at', [$from, $to])
            ->sum('total_amount');
    }

    public static function paidCountBetween(Carbon $from, Carbon $to): int
    {
        return static::paidOrders()->whereBetween('paid_at', [$from, $to])->count();
    }

    /**
     * Per-day series for the last $days days (oldest first, zero-filled).
     *
     * @return array<string, float> keyed by Y-m-d
     */
    public static function dailySeries(Builder $query, string $dateColumn, int $days = 7, ?string $sumColumn = null): array
    {
        $from = today()->subDays($days - 1);
        $aggregate = $sumColumn ? "SUM({$sumColumn})" : 'COUNT(*)';

        $rows = (clone $query)
            ->whereBetween($dateColumn, [$from, now()->endOfDay()])
            ->selectRaw("DATE({$dateColumn}) as day, {$aggregate} as aggregate")
            ->groupByRaw("DATE({$dateColumn})")
            ->pluck('aggregate', 'day');

        $series = [];
        for ($date = $from->copy(); $date->lte(today()); $date->addDay()) {
            $key = $date->toDateString();
            $series[$key] = (float) ($rows[$key] ?? 0);
        }

        return $series;
    }
}
