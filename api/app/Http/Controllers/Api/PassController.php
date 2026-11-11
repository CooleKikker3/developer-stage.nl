<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use App\Services\Mollie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Betalen via Mollie: de Stagepas, of een bundel extra brief- en CV-checks.
 *
 * 1. checkout: betaling aanmaken, de student gaat naar Mollie
 * 2. webhook: Mollie meldt dat de status veranderde (live)
 * 3. sync: de student komt terug op de kaart; status ophalen (werkt ook lokaal, zonder webhook)
 */
class PassController extends Controller
{
    public function checkout(Request $request, Mollie $mollie)
    {
        abort_unless(config('services.stagepas.enabled'), 404);
        $user = $request->user();
        abort_if($user->isCompanyAccount(), 403, 'De Stagepas is voor studenten.');

        // Digitale dienst: de student stemt in met directe levering en doet daarmee afstand van het herroepingsrecht
        $data = $request->validate([
            'product' => ['nullable', Rule::in(['pass', 'checks'])],
            'waive_withdrawal' => ['accepted'],
        ], ['waive_withdrawal.accepted' => 'Geef aan dat je akkoord gaat met directe levering.']);
        $product = $data['product'] ?? 'pass';

        if ($product === 'pass' && $user->hasPass()) {
            return response()->json(['message' => 'Je hebt de Stagepas al.'], 409);
        }
        if ($product === 'checks' && ! $user->hasPass()) {
            return response()->json(['message' => 'Extra checks kun je bijkopen als je de Stagepas hebt.'], 403);
        }

        [$price, $description, $checks] = $product === 'pass'
            ? [config('services.stagepas.price'), 'Stagepas developer-stage.nl', null]
            : [config('services.stagepas.bundle_price'), config('services.stagepas.bundle_size').' extra checks developer-stage.nl', config('services.stagepas.bundle_size')];
        $cents = (int) round((float) $price * 100);

        // Lokaal zonder Mollie-sleutel: meteen een (nep)betaling, zodat je de functies kunt proberen
        if (! $mollie->isConfigured()) {
            abort_unless(app()->isLocal() || app()->runningUnitTests(), 503, 'Betalen is nog niet ingesteld.');
            $user->payments()->create(['product' => $product, 'checks' => $checks, 'status' => 'open', 'amount_cents' => $cents, 'withdrawal_waived_at' => now()])->markAsPaid();

            return ['data' => ['checkout_url' => null, 'demo' => true, ...$this->state($user->refresh())]];
        }

        try {
            $payment = $mollie->createPayment(
                number_format($cents / 100, 2, '.', ''),
                $description,
                config('app.web_url').'/?stagepas=terug',
                ['user_id' => $user->id, 'product' => $product],
            );
        } catch (Throwable $exception) {
            Log::error($exception->getMessage());

            return response()->json(['message' => 'Betalen lukt nu niet. Probeer het later opnieuw.'], 502);
        }

        $user->payments()->create([
            'product' => $product,
            'checks' => $checks,
            'mollie_id' => $payment['id'],
            'status' => $payment['status'],
            'amount_cents' => $cents,
            'withdrawal_waived_at' => now(),
        ]);

        return ['data' => ['checkout_url' => $payment['checkout_url'], 'demo' => false]];
    }

    /** Na het betalen: de nieuwste betaling bij Mollie nakijken */
    public function sync(Request $request, Mollie $mollie)
    {
        $user = $request->user();
        $payment = $user->payments()->whereNotNull('mollie_id')->latest('id')->first();

        if ($payment && $payment->status !== 'paid' && $mollie->isConfigured()) {
            $this->apply($payment, $mollie->status($payment->mollie_id));
        }

        return ['data' => [
            ...$this->state($user->refresh()),
            'status' => $payment?->refresh()->status,
            'product' => $payment?->product,
        ]];
    }

    /**
     * Mollie stuurt alleen het id van de betaling; de status halen we zelf op (zo kan niemand een
     * betaling vervalsen met een nep-verzoek).
     */
    public function webhook(Request $request, Mollie $mollie)
    {
        $payment = Payment::where('mollie_id', (string) $request->input('id'))->first();

        if ($payment && $payment->status !== 'paid') {
            $this->apply($payment, $mollie->status($payment->mollie_id));
        }

        // Altijd 200: anders blijft Mollie het opnieuw proberen
        return response()->noContent(200);
    }

    private function apply(Payment $payment, ?string $status): void
    {
        if ($status === 'paid') {
            $payment->markAsPaid();
        } elseif ($status !== null) {
            $payment->update(['status' => $status]);
        }
    }

    private function state(User $user): array
    {
        return ['has_pass' => $user->hasPass(), 'extra_checks' => $user->extra_checks];
    }
}
