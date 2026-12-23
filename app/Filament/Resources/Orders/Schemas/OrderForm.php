<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders are created only by the storefront checkout. In the admin panel an
 * order can only move through Order::allowedTransitions(); prices and the
 * status timeline are read-only (they are set by checkout / transitions).
 */
class OrderForm
{
    public static function statusLabels(): array
    {
        return [
            'pending' => __('filament.order.status_pending'),
            'processing' => __('filament.order.status_processing'),
            'shipped' => __('filament.order.status_shipped'),
            'completed' => __('filament.order.status_completed'),
            'cancelled' => __('filament.order.status_cancelled'),
            'refunded' => __('filament.order.status_refunded'),
        ];
    }

    /** Current status + statuses it may transition to. */
    public static function statusOptions(?Order $record): array
    {
        $labels = static::statusLabels();

        if (! $record) {
            return $labels;
        }

        $allowed = [$record->status, ...(Order::allowedTransitions()[$record->status] ?? [])];

        return array_intersect_key($labels, array_flip($allowed));
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.order.information'))
                    ->schema([
                        TextInput::make('order_number')
                            ->label(__('filament.order.order_number'))
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('status')
                            ->label(__('filament.order.status'))
                            ->options(fn (?Order $record): array => static::statusOptions($record))
                            ->helperText(__('filament.order.status_transition_helper'))
                            ->required()
                            ->native(false),
                        Select::make('customer_id')
                            ->label(__('filament.order.customer'))
                            ->relationship('customer', 'name', fn (Builder $query) => $query->withTrashed())
                            ->disabled()
                            ->dehydrated(false),
                        Select::make('address_id')
                            ->label(__('filament.order.shipping_address'))
                            ->relationship(
                                'address',
                                'label',
                                // Only the order customer's addresses (plus the one already stored).
                                fn (Builder $query, Get $get, ?Order $record) => $query->where(
                                    fn (Builder $q) => $q->where('customer_id', $get('customer_id'))
                                        ->when($record?->address_id, fn (Builder $q, $id) => $q->orWhere('addresses.id', $id)),
                                ),
                            )
                            ->getOptionLabelFromRecordUsing(fn ($record): string => trim("{$record->label} — {$record->street_address}, {$record->city}", ' —,'))
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('voucher_id')
                            ->label(__('filament.order.voucher'))
                            ->relationship('voucher', 'code')
                            ->disabled()
                            ->dehydrated(false),
                        Textarea::make('notes')
                            ->label(__('filament.order.notes'))
                            ->columnSpanFull()
                            ->rows(2),
                    ])
                    ->columns(2),

                Section::make(__('filament.order.pricing'))
                    ->description(__('filament.order.pricing_readonly_helper'))
                    ->schema([
                        TextInput::make('subtotal')
                            ->label(__('filament.order.subtotal'))
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('shipping_cost')
                            ->label(__('filament.order.shipping_cost'))
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('voucher_discount')
                            ->label(__('filament.order.discount'))
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('tax_amount')
                            ->label(__('filament.order.tax'))
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('total_amount')
                            ->label(__('filament.order.total_amount'))
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(5),

                Section::make(__('filament.order.timeline'))
                    ->schema([
                        DateTimePicker::make('paid_at')
                            ->label(__('filament.order.paid_at'))
                            ->disabled()
                            ->dehydrated(false),
                        DateTimePicker::make('shipped_at')
                            ->label(__('filament.order.shipped_at'))
                            ->disabled()
                            ->dehydrated(false),
                        DateTimePicker::make('completed_at')
                            ->label(__('filament.order.completed_at'))
                            ->disabled()
                            ->dehydrated(false),
                        DateTimePicker::make('cancelled_at')
                            ->label(__('filament.order.cancelled_at'))
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(4),
            ]);
    }
}
