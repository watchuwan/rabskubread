<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        $emailChanged = array_key_exists('email', $data)
            && strcasecmp((string) $data['email'], (string) $record->email) !== 0;

        $submittedVerifiedAt = array_key_exists('email_verified_at', $data)
            ? static::normalizeDate($data['email_verified_at'])
            : static::normalizeDate($record->email_verified_at);
        $verifiedAtTouched = $submittedVerifiedAt !== static::normalizeDate($record->email_verified_at);

        // A new email address is unverified, unless the admin explicitly set
        // the verification timestamp in this same save.
        if ($emailChanged && ! $verifiedAtTouched) {
            $data['email_verified_at'] = null;
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // email_verified_at is not mass-assignable on Customer.
        $hasVerifiedAt = array_key_exists('email_verified_at', $data);
        $verifiedAt = $data['email_verified_at'] ?? null;
        unset($data['email_verified_at']);

        $record->fill($data);

        if ($hasVerifiedAt) {
            $record->forceFill(['email_verified_at' => $verifiedAt]);
        }

        $record->save();

        return $record;
    }

    private static function normalizeDate(mixed $value): ?string
    {
        return blank($value) ? null : Carbon::parse($value)->format('Y-m-d H:i');
    }
}
