<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tarif PPN
    |--------------------------------------------------------------------------
    | PPN dihitung dari (subtotal - diskon promosi - diskon voucher), sebelum
    | ongkos kirim. 0.11 = 11%.
    */
    'tax_rate' => (float) env('SHOP_TAX_RATE', 0.11),
];
