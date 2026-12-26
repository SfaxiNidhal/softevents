<?php

namespace App\Enum;

enum Rsvp: string
{
    case Pending = 'pending';
    case Yes = 'yes';
    case No = 'no';

    public function label(): string
    {
        return match ($this) { self::Pending => 'En attente', self::Yes => 'Présent', self::No => 'Absent' };
    }
}
