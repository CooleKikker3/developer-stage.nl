<?php

namespace App\Providers\Filament;

use App\Support\BrandColor;
use App\Support\SeoUrls;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Bedrijfsportaal op /bedrijf: bedrijven maken hier een account, claimen hun bedrijf
 * en beheren daarna zelf hun profiel, vestigingen, vacatures en reacties op reviews.
 */
class CompanyPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('company')
            ->path('bedrijf')
            // Eigen login: ingelogd zijn in het beheer telt hier niet (en andersom)
            ->authGuard('company')
            ->login()
            ->registration()
            // Bevestigd e-mailadres: daarmee keuren we claims automatisch goed (e-maildomein = website)
            ->emailVerification()
            ->passwordReset()
            ->brandName('developer-stage.nl voor bedrijven')
            ->brandLogo(fn () => view('filament.brand', ['label' => 'Voor bedrijven']))
            ->favicon(SeoUrls::page('favicon.svg'))
            // Huisstijl van de kaart: donker, grijstinten en limoen als accent (zie web/src/assets/main.css)
            ->colors([
                'primary' => BrandColor::palette(),
                'gray' => Color::Zinc,
                'info' => Color::Violet, // "Meewerkstage" is lavendel op de kaart, niet blauw
            ])
            ->defaultThemeMode(ThemeMode::Dark)
            ->discoverResources(in: app_path('Filament/Company/Resources'), for: 'App\Filament\Company\Resources')
            ->discoverPages(in: app_path('Filament/Company/Pages'), for: 'App\Filament\Company\Pages')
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
