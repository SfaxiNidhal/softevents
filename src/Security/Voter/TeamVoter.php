<?php

namespace App\Security\Voter;

use App\Entity\Team;
use App\Entity\User;
use App\Enum\TeamRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** TEAM_VIEW : membres. TEAM_MANAGE : administrateurs du groupe. */
class TeamVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Team && \in_array($attribute, ['TEAM_VIEW', 'TEAM_MANAGE'], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        if ($user->admin) {
            return true;
        }
        $m = $subject->membershipOf($user);

        return $m && ('TEAM_VIEW' === $attribute || TeamRole::Admin === $m->role);
    }
}
