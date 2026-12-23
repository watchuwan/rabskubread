<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Support\Revenue;
use App\Models\Customer;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopCustomersWidget extends BaseWidget
{
    use HasWidgetShield;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Customer::query()
                    ->whereHas('orders', fn ($q) => Revenue::applyPaid($q))
                    ->withCount(['orders' => fn ($q) => Revenue::applyPaid($q)])
                    ->withSum(['orders as paid_total' => fn ($q) => Revenue::applyPaid($q)], 'total_amount')
                    ->orderByDesc('paid_total')
                    ->limit(10)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Customer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Total Orders')
                    ->sortable(),
                Tables\Columns\TextColumn::make('paid_total')
                    ->label('Total Spent')
                    ->money('IDR')
                    ->sortable(),
            ]);
    }
}
