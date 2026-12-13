<?php

namespace App\Filament\Schemas;

use App\Filament\Resources\Companies\CompanyResource;
use App\Services\DuplicateCompanyFinder;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Waarschuwing bovenaan een bedrijfsformulier als het bedrijf er misschien al in staat
 * (zie DuplicateCompanyFinder). Opslaan kan dan alleen na een vinkje "het is echt een ander bedrijf".
 * De velden waarop gecontroleerd wordt, moeten ->live(onBlur: true) zijn.
 */
class DuplicateWarning
{
    /** Velden die meetellen voor de controle */
    public const FIELDS = ['name', 'website', 'careers_url', 'email', 'phone_1', 'kvk_number'];

    /** Lijst met bedrijven die erop lijken, met link (alleen zichtbaar als er iets gevonden is) */
    public static function callout(): Callout
    {
        return Callout::make('Dit bedrijf staat er misschien al in')
            ->danger()
            ->description(fn (Get $get, ?Model $record) => self::list(self::matches($get, $record)))
            ->visible(fn (Get $get, ?Model $record) => self::matches($get, $record)->isNotEmpty())
            ->columnSpanFull();
    }

    /** Verplicht vinkje bij een nieuw bedrijf dat op een bestaand bedrijf lijkt */
    public static function confirmation(): Checkbox
    {
        return Checkbox::make('not_a_duplicate')
            ->label('Ik heb het gecontroleerd: dit is een ander bedrijf')
            ->accepted()
            ->dehydrated(false)
            ->visible(fn (Get $get, ?Model $record) => ! $record?->exists && self::matches($get, $record)->isNotEmpty())
            ->validationMessages(['accepted' => 'Controleer eerst of dit bedrijf er al in staat.'])
            ->columnSpanFull();
    }

    private static function matches(Get $get, ?Model $record): Collection
    {
        $input = collect(self::FIELDS)->mapWithKeys(fn ($field) => [$field => $get($field)])->all();
        $input['addresses'] = array_values((array) $get('addresses'));

        return app(DuplicateCompanyFinder::class)->find($input, $record?->getKey());
    }

    private static function list(Collection $matches): HtmlString
    {
        $items = $matches->map(fn (array $match) => sprintf(
            '<li><a href="%s" target="_blank" style="font-weight:600;text-decoration:underline">%s</a> (%s)</li>',
            e(CompanyResource::getUrl('edit', ['record' => $match['company']])),
            e($match['company']->name),
            e(implode(', ', $match['reasons'])),
        ))->join('');

        return new HtmlString("<ul style=\"margin:0.25rem 0 0;padding-left:1.1rem;list-style:disc\">{$items}</ul>");
    }
}
