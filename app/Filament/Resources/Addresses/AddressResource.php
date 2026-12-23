<?php

namespace App\Filament\Resources\Addresses;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Addresses\Pages\CreateAddress;
use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Addresses\Pages\ListAddresses;
use App\Filament\Resources\Addresses\Schemas\AddressForm;
use App\Filament\Resources\Addresses\Tables\AddressesTable;
use App\Models\Address;
use BackedEnum;
use Fahiem\FilamentPinpoint\PinpointEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AddressResource extends Resource
{
    protected static ?string $model = Address::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Customers;

    protected static ?int $navigationSort = 4;

    public static function getLabel(): string
    {
        return __('resources.address.singular');
    }

    public static function getPluralLabel(): string
    {
        return __('resources.address.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return AddressForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AddressesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            PinpointEntry::make('location')
                ->provider('leaflet')
                ->latField('latitude')
                ->lngField('longitude')
                ->defaultLocation(0.7893, 127.3791)
                ->height(400)
                ->columnSpanFull(),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAddresses::route('/'),
            'create' => CreateAddress::route('/create'),
            'edit' => EditAddress::route('/{record}/edit'),
        ];
    }

    /** A customer has at most one default address: unset the others when this one is default. */
    public static function enforceSingleDefault(\App\Models\Address $address): void
    {
        if (! $address->is_default) {
            return;
        }

        \App\Models\Address::query()
            ->where('customer_id', $address->customer_id)
            ->whereKeyNot($address->getKey())
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }
}
