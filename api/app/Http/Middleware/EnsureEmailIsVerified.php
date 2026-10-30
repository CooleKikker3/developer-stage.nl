<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Voor acties met gevolgen buiten de site (betalen, mailen, solliciteren, reviews): eerst je e-mailadres bevestigen.
 */
class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Bevestig eerst je e-mailadres. Klik op de link in de mail die we je stuurden.',
                'unverified' => true,
            ], 403);
        }

        return $next($request);
    }
}
