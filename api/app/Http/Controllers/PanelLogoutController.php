<?php

namespace App\Http\Controllers;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;

/**
 * Uitloggen uit één paneel. Het beheer en het bedrijfsportaal hebben elk een eigen login (guard);
 * Filament zou bij uitloggen de hele sessie leegmaken en je dus ook uit het andere paneel gooien.
 * Vervangt Filament's LogoutController (zie AppServiceProvider).
 */
class PanelLogoutController
{
    public function __invoke(): LogoutResponse
    {
        Filament::auth()->logout();

        // Nieuw sessie-id en CSRF-token, maar de login van het andere paneel blijft staan
        session()->migrate(true);
        session()->regenerateToken();

        return app(LogoutResponse::class);
    }
}
