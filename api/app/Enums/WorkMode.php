<?php

namespace App\Enums;

enum WorkMode: string
{
    case OnSite = 'on_site';
    case Hybrid = 'hybrid';
    case Remote = 'remote';

    public function label(): string
    {
        return match ($this) {
            self::OnSite => 'Op locatie',
            self::Hybrid => 'Hybride',
            self::Remote => 'Remote',
        };
    }
}
