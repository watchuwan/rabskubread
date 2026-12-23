<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Models\ContactMessage;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight(fn ($record) => $record->status === 'unread' ? 'bold' : 'normal'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('subject')
                    ->label('Subjek')
                    ->searchable()
                    ->limit(50),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'unread'  => 'danger',
                        'read'    => 'warning',
                        'replied' => 'success',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'unread'  => 'Belum Dibaca',
                        'read'    => 'Sudah Dibaca',
                        'replied' => 'Sudah Dibalas',
                    }),

                TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'unread'  => 'Belum Dibaca',
                        'read'    => 'Sudah Dibaca',
                        'replied' => 'Sudah Dibalas',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->mutateRecordDataUsing(function (array $data, ContactMessage $record): array {
                        $record->markAsRead();

                        return $record->attributesToArray();
                    }),
                EditAction::make('edit')
                    ->label('Balas')
                    ->icon('heroicon-o-paper-airplane')
                    ->modalHeading('Balas Pesan')
                    ->modalSubmitActionLabel('Kirim Balasan')
                    ->successNotificationTitle('Balasan terkirim ke email pengirim')
                    ->mutateRecordDataUsing(function (array $data, ContactMessage $record): array {
                        $record->markAsRead();

                        return $record->attributesToArray();
                    })
                    ->using(function (ContactMessage $record, array $data, EditAction $action): ContactMessage {
                        try {
                            $record->sendReply($data['reply']);
                        } catch (TransportExceptionInterface $e) {
                            report($e);
                            $record->refresh();

                            Notification::make()
                                ->danger()
                                ->title('Balasan gagal dikirim')
                                ->body('Server email menolak atau tidak dapat dihubungi. Balasan belum disimpan; silakan coba lagi.')
                                ->send();

                            $action->halt();
                        }

                        return $record;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
