<?php

namespace App\Security\Voter;

use App\Entity\Task;
use App\Entity\User;
use App\Security\Access;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** TASK_VIEW, TASK_STATUS (responsable de la tâche ou gestionnaire), TASK_MANAGE */
class TaskVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Task && \in_array($attribute, ['TASK_VIEW', 'TASK_STATUS', 'TASK_MANAGE'], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        $parent = $subject->parent();
        if (!$user instanceof User || !$parent) {
            return false;
        }
        $view = Access::view($parent, $user);

        return match ($attribute) {
            'TASK_VIEW' => $view,
            'TASK_STATUS' => $view && ($subject->assignee === $user || Access::manage($parent, $user)),
            'TASK_MANAGE' => Access::manage($parent, $user),
        };
    }
}
