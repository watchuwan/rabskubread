<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;

/**
 * Admin login: email + password only.
 *
 * Logging in by name was removed because `users.name` is not unique, so a
 * name could match the wrong account. Failure errors are reported on the
 * real form field (`data.email`), which the parent page already does.
 */
class CustomLogin extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();

        $user = Filament::auth()->user();

        if ($response !== null && $user instanceof User) {
            $user->updateLastLogin();
        }

        return $response;
    }
}
