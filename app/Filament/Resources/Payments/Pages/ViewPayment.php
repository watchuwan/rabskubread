<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Filament\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * Payments are read-only in the admin panel: their status is driven by
 * Midtrans webhooks and order transitions. Editing them here would desync
 * the payment from its order.
 */
class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;
}
