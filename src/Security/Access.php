<?php

namespace App\Security;

use App\Entity\Event;
use App\Entity\Project;
use App\Entity\User;
use App\Enum\TeamRole;

/** Règles de droits, au même endroit pour les trois types d'objets */
final class Access
{
    public static function teamAdmin(Project|Event $item, User $user): bool
    {
        return TeamRole::Admin === $item->team?->membershipOf($user)?->role;
    }

    public static function view(Project|Event $item, User $user): bool
    {
        // Groupe : ses membres seulement. Objet personnel (sans groupe) : son créateur.
        return $user->admin || ($item->team ? null !== $item->team->membershipOf($user) : $item->owner === $user);
    }

    /** Modifier le contenu et attribuer les tâches */
    public static function manage(Project|Event $item, User $user): bool
    {
        if ($user->admin) {
            return true;
        }
        if ($item->team) {
            if (!$item->team->membershipOf($user)) {
                return false; // un ancien membre perd tous ses droits
            }
            if (self::teamAdmin($item, $user)) {
                return true;
            }
        }
        if ($item instanceof Project) {
            return $item->manager === $user || (!$item->team && $item->owner === $user);
        }

        return $item->owner === $user || $item->project?->manager === $user;
    }

    public static function delete(Project|Event $item, User $user): bool
    {
        if ($item instanceof Event) {
            return self::manage($item, $user);
        }

        return $user->admin || self::teamAdmin($item, $user) || (!$item->team && $item->owner === $user);
    }
}
