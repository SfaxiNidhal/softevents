<?php

namespace App\Service;

use App\Entity\Event;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/** Listes filtrées selon l'utilisateur : le filtrage se fait dans la requête */
class Visible
{
    public function __construct(private EntityManagerInterface $em) {}

    /** @return Event[] */
    public function events(User $u, ?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null, bool $includeAll = true): array
    {
        $qb = $this->em->createQueryBuilder()->select('e')->from(Event::class, 'e')->orderBy('e.startAt', 'ASC');
        // includeAll = false : agenda personnel, même pour l'administrateur
        if (!$u->admin || !$includeAll) {
            $qb->leftJoin('e.team', 't')->leftJoin('t.memberships', 'm', 'WITH', 'm.user = :u')
                ->andWhere('m.id IS NOT NULL OR (e.team IS NULL AND e.owner = :u)')->setParameter('u', $u);
        }
        if ($from) {
            $qb->andWhere('e.endAt >= :from')->setParameter('from', $from);
        }
        if ($to) {
            $qb->andWhere('e.startAt < :to')->setParameter('to', $to);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return Project[] */
    public function projects(User $u): array
    {
        $qb = $this->em->createQueryBuilder()->select('p')->from(Project::class, 'p')->orderBy('p.name');
        if (!$u->admin) {
            $qb->leftJoin('p.team', 't')->leftJoin('t.memberships', 'm', 'WITH', 'm.user = :u')
                ->andWhere('m.id IS NOT NULL OR (p.team IS NULL AND p.owner = :u)')->setParameter('u', $u);
        }

        return $qb->getQuery()->getResult();
    }

    /** Tâches ouvertes confiées à l'utilisateur et toujours accessibles */
    public function myTasks(User $u): array
    {
        $tasks = $this->em->createQuery('SELECT t FROM '.Task::class.' t WHERE t.assignee = :u AND t.status != :done ORDER BY t.dueAt')
            ->setParameters(['u' => $u, 'done' => 'done'])->getResult();

        return array_values(array_filter($tasks, fn (Task $t) => \App\Security\Access::view($t->parent(), $u)));
    }
}
