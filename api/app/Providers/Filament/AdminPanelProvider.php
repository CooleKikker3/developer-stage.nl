<?php

namespace App\Providers\Filament;

use App\Support\BrandColor;
use App\Support\SeoUrls;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            // Tweestapsverificatie met een authenticator-app; verplicht voor beheerders (ADMIN_REQUIRE_2FA)
            ->profile()
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: fn () => (bool) config('app.admin_require_2fa'),
            )
            ->brandName('developer-stage.nl')
            ->brandLogo(fn () => view('filament.brand', ['label' => 'Beheer']))
            ->favicon(SeoUrls::page('favicon.svg'))
            // Huisstijl van de kaart: donker, grijstinten en limoen als accent (zie web/src/assets/main.css)
            ->colors([
                'primary' => BrandColor::palette(),
                'gray' => Color::Zinc,
                'info' => Color::Violet, // "Meewerkstage" is lavendel op de kaart, niet blauw
            ])
            ->defaultThemeMode(ThemeMode::Dark)
            ->navigationGroups(['Te doen', 'Inhoud', 'Instellingen'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
