<?php

namespace App\Filament\Resources\VacancySubmissions\Pages;

use App\Filament\Resources\VacancySubmissions\VacancySubmissionResource;
use Filament\Resources\Pages\ManageRecords;

class ManageVacancySubmissions extends ManageRecords
{
    protected static string $resource = VacancySubmissionResource::class;

    protected static ?string $title = 'Ingestuurde vacatures';
}
