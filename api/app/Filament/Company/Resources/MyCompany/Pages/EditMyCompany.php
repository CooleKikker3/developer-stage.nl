<?php

namespace App\Filament\Company\Resources\MyCompany\Pages;

use App\Filament\Company\Resources\MyCompany\MyCompanyResource;
use App\Support\SeoUrls;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditMyCompany extends EditRecord
{
    protected static string $resource = MyCompanyResource::class;

    // Geen id in de URL: altijd het bedrijf van de ingelogde gebruiker
    public function mount(int|string|null $record = null): void
    {
        parent::mount(auth()->user()->company_id);
    }

    public function getTitle(): string
    {
        return $this->record->name;
    }

    // Profiel, Vacatures, Contactpersonen en Reviews als tabbladen naast elkaar
    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Profiel';
    }

    public function getContentTabIcon(): string|\BackedEnum|null
    {
        return Heroicon::OutlinedBuildingOffice2;
    }

    // Geen breadcrumb naar een (lege) lijst met bedrijven
    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Bekijk op de kaart')
                ->icon(Heroicon::OutlinedMap)
                ->color('gray')
                ->url(SeoUrls::company($this->record), shouldOpenInNewTab: true),
        ];
    }
}
