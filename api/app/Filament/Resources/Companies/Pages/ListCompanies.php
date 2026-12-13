<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Pages\ListRecords;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('quickAdd')
                ->label('Snel toevoegen')
                ->icon(Heroicon::OutlinedBolt)
                ->color('gray')
                ->url(CompanyResource::getUrl('quick-add')),
            CreateAction::make(),
        ];
    }
}
