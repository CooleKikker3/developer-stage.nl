<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Saved = 'saved';
    case Applied = 'applied';
    case Interview = 'interview';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Saved => 'Bewaard',
            self::Applied => 'Gesolliciteerd',
            self::Interview => 'Gesprek',
            self::Accepted => 'Aangenomen',
            self::Rejected => 'Afgewezen',
        };
    }
}
