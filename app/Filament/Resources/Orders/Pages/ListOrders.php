<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

/** Orders are created by the storefront checkout only. */
class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;
}
