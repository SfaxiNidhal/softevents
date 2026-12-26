<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void {}

    // Après le mot de passe : ne révèle pas l'état d'un compte à un inconnu
    public function checkPostAuth(UserInterface $user): void
    {
        if ($user instanceof User && !$user->active) {
            throw new CustomUserMessageAccountStatusException('Ce compte est désactivé.');
        }
        if ($user instanceof User && !$user->verified) {
            throw new CustomUserMessageAccountStatusException('Adresse e-mail non vérifiée : suivez le lien reçu, ou utilisez « Mot de passe oublié ».');
        }
    }
}
