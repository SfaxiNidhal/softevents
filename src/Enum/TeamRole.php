<?php

namespace App\Enum;

enum TeamRole: string
{
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return self::Admin === $this ? 'Administrateur' : 'Membre';
    }
}
