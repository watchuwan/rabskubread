<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make("order_number")
                    ->label(__("filament.order.order_number"))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                BadgeColumn::make("status")
                    ->label(__("filament.order.status"))
                    ->colors([
                        "warning" => "pending",
                        "info" => "processing",
                        "primary" => "shipped",
                        "success" => "completed",
                        "danger" => "cancelled",
                        "danger" => "refunded",
                    ])
                    ->formatStateUsing(
                        fn($state): string => match ($state) {
                            "pending" => __("filament.order.status_pending"),
                            "processing" => __(
                                "filament.order.status_processing",
                            ),
                            "shipped" => __("filament.order.status_shipped"),
                            "completed" => __(
                                "filament.order.status_completed",
                            ),
                            "cancelled" => __(
                                "filament.order.status_cancelled",
                            ),
                            "refunded" => __("filament.order.status_refunded"),
                            default => $state,
                        },
                    ),
                TextColumn::make("customer.name")
                    ->label(__("filament.order.customer"))
                    ->searchable()
                    ->sortable(),
                TextColumn::make("total_amount")
                    ->label(__("filament.order.total_amount"))
                    ->money("IDR")
                    ->sortable(),
                TextColumn::make("paid_at")
                    ->label(__("filament.order.paid_at"))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make("created_at")
                    ->label(__("filament.common.created_at"))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make("status")
                    ->label(__("filament.order.status"))
                    ->options([
                        "pending" => __("filament.order.status_pending"),
                        "processing" => __("filament.order.status_processing"),
                        "shipped" => __("filament.order.status_shipped"),
                        "completed" => __("filament.order.status_completed"),
                        "cancelled" => __("filament.order.status_cancelled"),
                        "refunded" => __("filament.order.status_refunded"),
                    ]),
                SelectFilter::make("customer")
                    ->relationship("customer", "name")
                    ->label(__("filament.order.customer")),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->label(__("filament.common.edit")),
                DeleteAction::make()->visible(fn ($record) => $record->isDeletable() && ! $record->trashed()),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                Action::make("export_excel")
                    ->label("Export to Excel")
                    ->icon("heroicon-o-document-arrow-down")
                    ->color("success")
                    ->action(function ($livewire) {
                        $rows = static::csvRows($livewire->getFilteredTableQuery());

                        return response()->streamDownload(function () use ($rows) {
                            $csv = fopen("php://output", "w");
                            foreach ($rows as $row) {
                                fputcsv($csv, $row);
                            }
                            fclose($csv);
                        }, "orders-" . now()->format("Y-m-d") . ".csv");
                    }),
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label(
                        __("filament.common.delete"),
                    ),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Header + one row per order. Customers may be soft-deleted, so they are
     * loaded withTrashed and accessed null-safely.
     *
     * @return list<list<string>>
     */
    public static function csvRows(Builder $query): array
    {
        $orders = $query
            ->with(["customer" => fn ($q) => $q->withTrashed()])
            ->get();

        $rows = [["Order Number", "Customer", "Status", "Total", "Date"]];

        foreach ($orders as $order) {
            /** @var Order $order */
            $rows[] = array_map(static::escapeCsvCell(...), [
                $order->order_number,
                $order->customer?->name,
                $order->status,
                $order->total_amount,
                $order->created_at?->format("Y-m-d H:i:s"),
            ]);
        }

        return $rows;
    }

    /** Neutralise spreadsheet formula injection (CSV injection). */
    public static function escapeCsvCell(mixed $value): string
    {
        $value = (string) ($value ?? "");

        return $value !== "" && in_array($value[0], ["=", "+", "-", "@", "\t", "\r"], true)
            ? "'" . $value
            : $value;
    }
}
