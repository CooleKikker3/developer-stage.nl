<?php

namespace App\Enums;

enum VacancyType: string
{
    case Graduation = 'graduation';
    case WorkPlacement = 'work_placement';

    public function label(): string
    {
        return match ($this) {
            self::Graduation => 'Afstudeerstage',
            self::WorkPlacement => 'Meewerkstage',
        };
    }
}
