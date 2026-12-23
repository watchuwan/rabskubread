<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn ($record) => $record->isDeletable() && ! $record->trashed()),
            RestoreAction::make(),
        ];
    }

    /**
     * Status changes go through Order::transitionTo() so that timestamps,
     * stock, voucher usage and payment status stay consistent.
     *
     * @param  Order  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $newStatus = $data['status'] ?? null;
        unset($data['status']);

        try {
            DB::transaction(function () use ($record, $data, $newStatus): void {
                $record->update($data);

                if ($newStatus !== null && $newStatus !== $record->status) {
                    $record->transitionTo($newStatus);
                }
            });
        } catch (\DomainException $e) {
            $record->refresh();

            Notification::make()
                ->danger()
                ->title(__('filament.order.transition_failed'))
                ->body($e->getMessage())
                ->send();

            $this->halt();
        }

        return $record;
    }

    protected function afterSave(): void
    {
        // Status options and timeline depend on the new status.
        $this->refreshFormData(['status', 'paid_at', 'shipped_at', 'completed_at', 'cancelled_at']);
    }
}
