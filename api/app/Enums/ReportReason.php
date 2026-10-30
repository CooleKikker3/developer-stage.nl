<?php

namespace App\Enums;

enum ReportReason: string
{
    case VacancyGone = 'vacancy_gone';
    case CompanyGone = 'company_gone';
    case IncorrectInfo = 'incorrect_info';
    case BadTreatment = 'bad_treatment';
    case Discrimination = 'discrimination';
    case Scam = 'scam';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VacancyGone => 'Vacature bestaat niet meer',
            self::CompanyGone => 'Bedrijf bestaat niet meer',
            self::IncorrectInfo => 'Gegevens kloppen niet',
            self::BadTreatment => 'Slecht behandeld (stage of sollicitatie)',
            self::Discrimination => 'Discriminatie of intimidatie',
            self::Scam => 'Nep of oplichting',
            self::Other => 'Anders',
        };
    }

    /**
     * Welke redenen je kunt kiezen bij een bedrijf ('company') of een vacature ('vacancy').
     *
     * @return array<self>
     */
    public static function for(string $target): array
    {
        return match ($target) {
            'company' => [self::CompanyGone, self::IncorrectInfo, self::BadTreatment, self::Discrimination, self::Scam, self::Other],
            'vacancy' => [self::VacancyGone, self::IncorrectInfo, self::BadTreatment, self::Discrimination, self::Scam, self::Other],
        };
    }
}
