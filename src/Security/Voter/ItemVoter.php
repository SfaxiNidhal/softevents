<?php

namespace App\Security\Voter;

use App\Entity\Event;
use App\Entity\Project;
use App\Entity\User;
use App\Security\Access;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** VIEW, MANAGE, DELETE sur un projet ou un événement */
class ItemVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return ($subject instanceof Project || $subject instanceof Event) && \in_array($attribute, ['VIEW', 'MANAGE', 'DELETE'], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        return $user instanceof User && match ($attribute) {
            'VIEW' => Access::view($subject, $user),
            'MANAGE' => Access::manage($subject, $user),
            'DELETE' => Access::delete($subject, $user),
        };
    }
}
