<?php

namespace App\Enums;

/** Is software het product van het bedrijf, of heeft het bedrijf een eigen IT-afdeling? */
enum CompanyType: string
{
    case SoftwareCompany = 'software_company';
    case ItDepartment = 'it_department';

    public function label(): string
    {
        return match ($this) {
            self::SoftwareCompany => 'Softwarebedrijf',
            self::ItDepartment => 'Bedrijf met IT-afdeling',
        };
    }
}
