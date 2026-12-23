<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.payment.information'))
                    ->schema([
                        Select::make('order_id')
                            ->label(__('filament.payment.order'))
                            ->relationship('order', 'order_number')
                            ->searchable()
                            ->disabled()
                            ->columnSpanFull(),
                        TextInput::make('payment_number')
                            ->label(__('filament.payment.payment_number'))
                            ->disabled(),
                        Select::make('status')
                            ->label(__('filament.payment.status'))
                            ->options([
                                'pending' => __('filament.payment.status_pending'),
                                'success' => __('filament.payment.status_success'),
                                'failed' => __('filament.payment.status_failed'),
                                'expired' => __('filament.payment.status_expired'),
                                'refunded' => __('filament.payment.status_refunded'),
                            ])
                            ->disabled()
                            ->helperText(__('filament.payment.readonly_helper'))
                            ->native(false),
                    ])
                    ->columns(2),

                Section::make(__('filament.payment.details'))
                    ->schema([
                        TextInput::make('amount')
                            ->label(__('filament.payment.amount'))
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->disabled(),
                        DateTimePicker::make('paid_at')
                            ->label(__('filament.payment.paid_at'))
                            ->disabled(),
                        TextInput::make('midtrans_transaction_id')
                            ->label(__('filament.payment.transaction_id'))
                            ->disabled(),
                        Textarea::make('midtrans_response')
                            ->label(__('filament.payment.midtrans_response'))
                            ->columnSpanFull()
                            ->rows(6)
                            ->formatStateUsing(fn ($state): ?string => is_array($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                : $state)
                            ->disabled(),
                    ])
                    ->columns(2),
            ]);
    }
}
