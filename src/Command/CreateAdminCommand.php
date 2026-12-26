<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Crée ou promeut un administrateur')]
class CreateAdminCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher) { parent::__construct(); }

    protected function configure(): void { $this->addArgument('email', InputArgument::REQUIRED); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower($input->getArgument('email'));
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]) ?? (new User())->setEmail($email)->setName('Administrateur');
        // Le mot de passe est demandé sans écho : il ne reste pas dans l'historique
        $password = (string) $io->askHidden('Mot de passe (12 caractères minimum)');
        if (mb_strlen($password) < 12) {
            $io->error('Mot de passe trop court.');

            return Command::FAILURE;
        }
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $user->admin = $user->verified = $user->active = true;
        $this->em->persist($user);
        $this->em->flush();
        $io->success("Administrateur prêt : $email");

        return Command::SUCCESS;
    }
}
