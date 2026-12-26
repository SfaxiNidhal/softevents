<?php

namespace App\Command;

use App\Entity\Event;
use App\Entity\Task;
use App\Enum\EventStatus;
use App\Enum\Rsvp;
use App\Enum\TaskStatus;
use App\Service\Notifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:send-reminders', description: 'Rappels pour les 24 prochaines heures')]
class RemindersCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private Notifier $notifier) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new \DateTimeImmutable();
        $params = ['now' => $now, 'limit' => $now->modify('+24 hours')];
        $sent = 0;

        $events = $this->em->createQuery('SELECT e FROM '.Event::class.' e WHERE e.reminderSentAt IS NULL AND e.status != :cancelled AND e.startAt BETWEEN :now AND :limit')
            ->setParameters($params + ['cancelled' => EventStatus::Cancelled->value])->getResult();
        foreach ($events as $event) {
            $users = [$event->owner->getId() => $event->owner];
            foreach ($event->getParticipations() as $p) {
                if (Rsvp::No !== $p->answer) {
                    $users[$p->user->getId()] = $p->user;
                }
            }
            foreach ($users as $user) {
                $sent += (int) ($user->active && \App\Security\Access::view($event, $user) && $this->notifier->eventReminder($event, $user));
            }
            $event->reminderSentAt = $now;
        }

        $tasks = $this->em->createQuery('SELECT t FROM '.Task::class.' t WHERE t.reminderSentAt IS NULL AND t.status != :done AND t.assignee IS NOT NULL AND t.dueAt BETWEEN :now AND :limit')
            ->setParameters($params + ['done' => TaskStatus::Done->value])->getResult();
        foreach ($tasks as $task) {
            if ($task->assignee->active && \App\Security\Access::view($task->parent(), $task->assignee) && $this->notifier->taskReminder($task)) {
                ++$sent;
                $task->reminderSentAt = $now;
            }
        }
        $this->em->flush();
        $output->writeln("$sent rappel(s) envoyé(s).");

        return Command::SUCCESS;
    }
}
