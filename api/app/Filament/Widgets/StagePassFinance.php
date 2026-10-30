<?php

namespace App\Filament\Widgets;

use App\Models\LetterCheck;
use App\Models\Payment;
use App\Services\AnthropicCosts;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * Financieel: wat de Stagepas en bundels opbrengen, wat de brief- en CV-check kost bij Anthropic
 * (kostenrapport t/m gisteren), en een link naar de Google-factuur (OV-reistijden).
 */
class StagePassFinance extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Financieel';

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 4;

    protected function getStats(): array
    {
        // Opbrengst: alleen echte betalingen via Mollie (geen demo's), inclusief btw; passen én bundels checks
        $paid = Payment::where('status', 'paid')->whereNotNull('mollie_id');
        $revenue = (clone $paid)->sum('amount_cents') / 100;
        $revenueMonth = (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount_cents') / 100;
        $passes = (clone $paid)->where('product', 'pass')->count();
        $bundles = (clone $paid)->where('product', 'checks')->count();

        // AI-kosten van Anthropic, in dollars (zo rekent Anthropic)
        $dollars = app(AnthropicCosts::class)->dollarsBetween($this->since(), now());

        $checks = LetterCheck::count();
        $checksMonth = LetterCheck::where('created_at', '>=', now()->startOfMonth())->count();

        return [
            Stat::make('Opbrengst', $this->euro($revenue))
                ->description($this->euro($revenueMonth).' deze maand · '.$passes.' '.($passes === 1 ? 'pas' : 'passen').', '.$bundles.' '.($bundles === 1 ? 'bundel' : 'bundels').' checks')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make('AI-kosten', $dollars !== null ? '$ '.number_format($dollars, 2, ',', '.') : '–')
                ->description($dollars !== null ? 'Volgens Anthropic, t/m gisteren' : 'Vul ANTHROPIC_ADMIN_KEY in om dit te zien')
                ->icon(Heroicon::OutlinedCpuChip)
                ->color($dollars !== null ? 'gray' : 'warning'),
            // Google geeft de kosten niet simpel via een API; daarom een link naar de factuurpagina
            Stat::make('Google (OV-reistijden)', 'Bekijk kosten')
                ->description('Opent je factuur in Google Cloud')
                ->descriptionIcon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->icon(Heroicon::OutlinedMap)
                ->color('gray')
                ->url('https://console.cloud.google.com/billing', shouldOpenInNewTab: true),
            Stat::make('Brief- en CV-checks', $checks)
                ->description($checksMonth.' deze maand · '.config('services.anthropic.model').', '.config('services.anthropic.effort'))
                ->icon(Heroicon::OutlinedDocumentCheck),
        ];
    }

    /** Vanaf de dag van de eerste check of betaling, en anders vanaf het begin van de maand */
    private function since(): Carbon
    {
        $first = collect([
            LetterCheck::min('created_at'),
            Payment::where('status', 'paid')->min('paid_at'),
        ])->filter()->map(fn ($date) => Carbon::parse($date))->min();

        return $first?->startOfDay() ?? now()->startOfMonth();
    }

    private function euro(float $amount): string
    {
        return '€ '.number_format($amount, 2, ',', '.');
    }
}
