<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $user = User::create($data);
        $user->sendEmailVerificationNotification();

        return $this->tokenResponse($user, 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Deze combinatie van e-mail en wachtwoord klopt niet.',
            ]);
        }

        return $this->tokenResponse($user);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * Wachtwoord vergeten: stuur een herstellink. Altijd hetzelfde antwoord,
     * zodat niemand kan uitzoeken welke e-mailadressen een account hebben.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __(Password::RESET_LINK_SENT)]);
    }

    /**
     * Nieuw wachtwoord instellen met de code uit de e-mail.
     */
    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            // Overal uitloggen: wie het oude wachtwoord had, kan er niet meer in
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __($status)]);
    }

    /** Link uit de bevestigingsmail (ondertekend): e-mailadres bevestigen en terug naar de kaart */
    public function verifyEmail(int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->away(config('app.web_url').'/?email=bevestigd');
    }

    public function resendVerification(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['message' => 'We hebben de bevestigingsmail opnieuw gestuurd.']);
    }

    /**
     * Account verwijderen (AVG). Alles gaat mee: reviews, opgeslagen stages, alerts, checks en betalingen.
     * Betalingen staan voor de boekhouding ook in het Mollie-dashboard.
     */
    public function destroy(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password:sanctum']], [
            'password.current_password' => 'Dit wachtwoord klopt niet.',
        ]);

        $user = $request->user();
        abort_if($user->is_admin, 403, 'Een beheerdersaccount verwijder je in het beheer.');

        // Laatste account van een bedrijf weg? Dan kan iemand anders het bedrijf weer claimen
        if ($user->company && $user->company->users()->count() === 1) {
            $user->company->forceFill(['claimed_at' => null])->save();
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return $this->userData($request->user());
    }

    private function tokenResponse(User $user, int $status = 200)
    {
        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user' => $this->userData($user),
        ], $status);
    }

    // Wat de webapp over de ingelogde gebruiker weet
    private function userData(User $user): array
    {
        return [
            ...$user->only(['id', 'name', 'email', 'is_admin']),
            'is_company' => $user->isCompanyAccount(), // bedrijven kunnen niet solliciteren of reviews schrijven
            'has_pass' => $user->hasPass(),
            'email_verified' => $user->hasVerifiedEmail(),
        ];
    }
}
