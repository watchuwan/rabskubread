<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // email_verified_at is not mass-assignable on Customer.
        $verifiedAt = $data['email_verified_at'] ?? null;
        unset($data['email_verified_at']);

        $record = new (static::getModel())($data);
        $record->forceFill(['email_verified_at' => $verifiedAt]);
        $record->save();

        return $record;
    }
}
