<?php

namespace App\Filament\Resources\Vacancies\Pages;

use App\Filament\Resources\Vacancies\VacancyResource;
use App\Models\Vacancy;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVacancies extends ManageRecords
{
    protected static string $resource = VacancyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Vacature toevoegen')
                ->modalWidth('4xl')
                // company_id staat bewust niet in $fillable
                ->using(function (array $data) {
                    $vacancy = new Vacancy($data);
                    $vacancy->company_id = $data['company_id'];
                    $vacancy->save();

                    return $vacancy;
                }),
        ];
    }
}
