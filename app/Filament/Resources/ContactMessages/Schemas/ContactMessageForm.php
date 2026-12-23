<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        // Sender data is read-only; only the reply is editable. Status/replied_at
        // are set by ContactMessage::sendReply().
        return $schema->components([
            TextInput::make('name')->label('Nama')->disabled(),
            TextInput::make('email')->label('Email')->disabled(),
            TextInput::make('subject')->label('Subjek')->disabled()->columnSpanFull(),
            Textarea::make('message')->label('Pesan')->rows(5)->columnSpanFull()->disabled(),
            Select::make('status')
                ->label('Status')
                ->options([
                    'unread'  => 'Belum Dibaca',
                    'read'    => 'Sudah Dibaca',
                    'replied' => 'Sudah Dibalas',
                ])
                ->disabled(),
            DateTimePicker::make('replied_at')->label('Dibalas Pada')->disabled(),
            Textarea::make('reply')
                ->label('Balasan')
                ->helperText('Balasan akan dikirim ke email pengirim.')
                ->required()
                ->maxLength(5000)
                ->rows(4)
                ->columnSpanFull(),
        ]);
    }
}
