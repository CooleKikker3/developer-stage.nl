<?php

namespace App\Providers;

use App\Http\Controllers\PanelLogoutController;
use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Auth\Http\Controllers\LogoutController;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Uitloggen uit één paneel laat de login van het andere paneel staan
        $this->app->bind(LogoutController::class, PanelLogoutController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Korte namen in de database (reports.reportable_type) in plaats van klassennamen
        Relation::morphMap([
            'company' => Company::class,
            'vacancy' => Vacancy::class,
        ]);

        // Wie mag de volledige reviews lezen? Met de Stagepas. Zonder pas zie je wel de sterren,
        // titel en datum (zie ReviewController::index), zodat je weet wat je mist.
        Gate::define('read-full-reviews', fn (?User $user) => (bool) $user?->hasPass());

        // E-mail bevestigen na registreren op de kaart. De link werkt zonder inloggen (ondertekend, 2 dagen geldig)
        // en stuurt daarna terug naar de kaart. Het bedrijfsportaal (Filament) maakt zijn eigen link.
        VerifyEmail::createUrlUsing(fn (User $user) => URL::temporarySignedRoute(
            'verification.api',
            now()->addDays(2),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        ));

        // "Wachtwoord vergeten" via de webapp: de link in de e-mail opent de webapp.
        // (Het beheerpaneel en bedrijfsportaal maken hun eigen link, via Filament.)
        ResetPassword::createUrlUsing(fn (User $user, string $token) => config('app.web_url')
            .'/?wachtwoord-herstellen='.$token.'&email='.urlencode($user->email));
    }
}
