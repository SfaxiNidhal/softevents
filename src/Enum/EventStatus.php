<?php

namespace App\Enum;

enum EventStatus: string
{
    case Planned = 'planned';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) { self::Planned => 'Prévu', self::Confirmed => 'Confirmé', self::Cancelled => 'Annulé' };
    }
}
