<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Support\SeoUrls;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    // Profiel, Vacatures en Contactpersonen als tabbladen naast elkaar (zoals in het bedrijfsportaal)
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('map')
                ->label('Bekijk op de kaart')
                ->icon(Heroicon::OutlinedMap)
                ->color('gray')
                ->url(fn () => SeoUrls::company($this->record), shouldOpenInNewTab: true),
            // Verwijderen zit achter het menu: het haalt ook alle vacatures en reviews weg
            ActionGroup::make([
                DeleteAction::make()
                    ->modalDescription('Dit verwijdert het bedrijf met alle vestigingen, vacatures en reviews. Dit kan niet ongedaan worden gemaakt.'),
            ])->icon(Heroicon::OutlinedEllipsisVertical)->color('gray'),
        ];
    }
}
