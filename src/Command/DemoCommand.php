<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Enum\TeamRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:demo', description: 'Données fictives (tests locaux uniquement)')]
class DemoCommand extends Command
{
    public const PASSWORD = 'Demo-SoftEvents-2026';

    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->em->getRepository(User::class)->count([]) > 0) {
            $output->writeln('Base non vide : rien à faire.');

            return Command::SUCCESS;
        }
        $users = [];
        foreach (['admin' => 'Admin Démo', 'chef' => 'Sarah Responsable', 'membre' => 'Karim Membre'] as $key => $name) {
            $u = (new User())->setEmail("$key@demo.test")->setName($name);
            $u->setPassword($this->hasher->hashPassword($u, self::PASSWORD));
            $u->verified = true;
            $u->admin = 'admin' === $key;
            $this->em->persist($users[$key] = $u);
        }
        $team = new Team();
        $team->name = 'Équipe Projet';
        $team->add($users['chef'], TeamRole::Admin);
        $team->add($users['membre'], TeamRole::Member);
        $category = new Category();
        $category->name = 'Réunion';
        $project = new Project();
        $project->name = 'Lancement du site';
        $project->team = $team;
        $project->owner = $project->manager = $users['chef'];
        $event = new Event();
        $event->title = 'Réunion de lancement';
        $event->location = 'Salle A';
        $event->startAt = new \DateTimeImmutable('+2 days 09:00');
        $event->endAt = $event->startAt->modify('+2 hours');
        $event->owner = $users['chef'];
        $event->team = $team;
        $event->project = $project;
        $event->category = $category;
        $event->invite($users['membre']);
        array_map($this->em->persist(...), [$team, $category, $project, $event]);
        foreach ([['Rédiger le cahier des charges', TaskStatus::Done, 'chef'], ['Préparer la maquette', TaskStatus::Doing, 'membre'], ['Mettre en ligne', TaskStatus::Todo, 'membre']] as $i => [$title, $status, $who]) {
            $t = new Task();
            $t->title = $title;
            $t->status = $status;
            $t->assignee = $users[$who];
            $t->project = $project;
            $t->dueAt = new \DateTimeImmutable('+'.(3 + $i).' days 18:00');
            $this->em->persist($t);
        }
        $this->em->flush();
        $output->writeln('Comptes admin@demo.test, chef@demo.test, membre@demo.test — mot de passe : '.self::PASSWORD);

        return Command::SUCCESS;
    }
}
