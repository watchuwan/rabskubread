<?php

namespace App\Support;

use App\Models\Setting;

/** Nama toko dari Pengaturan admin (fallback: APP_NAME). */
class StoreName
{
    public static function get(): string
    {
        try {
            return (string) (Setting::get('app_name') ?: config('app.name'));
        } catch (\Throwable) {
            return (string) config('app.name');
        }
    }
}
