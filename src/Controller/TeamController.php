<?php

namespace App\Controller;

use App\Entity\Invitation;
use App\Entity\Membership;
use App\Entity\Participation;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\TeamRole;
use App\Service\Notifier;
use App\Service\Tokens;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TeamController extends BaseController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('/teams', name: 'team_index')]
    public function index(Request $request): Response
    {
        $team = new Team();
        $form = $this->createFormBuilder($team)->add('name', null, ['label' => 'Nom du groupe', 'empty_data' => ''])->add('description', null, ['required' => false])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $team->add($this->me(), TeamRole::Admin);
            $this->em->persist($team);
            $this->em->flush();

            return $this->redirectToRoute('team_show', ['id' => $team->getId()]);
        }
        $teams = $this->me()->admin ? $this->em->getRepository(Team::class)->findAll() : $this->myTeams();

        return $this->render('team/index.html.twig', ['teams' => $teams, 'form' => $form]);
    }

    #[Route('/teams/{id<\d+>}', name: 'team_show')]
    public function show(Team $team): Response
    {
        $this->denyAccessUnlessGranted('TEAM_VIEW', $team);

        return $this->render('team/show.html.twig', ['team' => $team]);
    }

    #[Route('/teams/{id<\d+>}/invite', name: 'team_invite', methods: ['POST'])]
    public function invite(Team $team, Request $request, Notifier $notifier): Response
    {
        $this->denyAccessUnlessGranted('TEAM_MANAGE', $team);
        $this->checkCsrf($request);
        $email = mb_strtolower(trim((string) $request->request->get('email')));
        if (!filter_var($email, \FILTER_VALIDATE_EMAIL) || \strlen($email) > 180) {
            $this->addFlash('error', 'Adresse invalide.');
        } else {
            $token = bin2hex(random_bytes(32));
            $this->em->persist(new Invitation($team, $email, Tokens::hash($token)));
            $this->em->flush();
            $notifier->invitation($email, $team->name, $this->me()->getName(), $token);
            $this->addFlash('success', 'Invitation envoyée.');
        }

        return $this->redirectToRoute('team_show', ['id' => $team->getId()]);
    }

    #[Route('/invitation/{token}', name: 'invitation_accept')]
    public function accept(string $token, Request $request): Response
    {
        $invitation = $this->em->getRepository(Invitation::class)->findOneBy(['tokenHash' => Tokens::hash($token)]);
        // L'invitation n'est valable que pour le destinataire
        if (!$invitation || $invitation->expiresAt < new \DateTimeImmutable() || $invitation->email !== $this->me()->getEmail()) {
            $this->addFlash('error', 'Invitation invalide, expirée ou destinée à une autre adresse.');

            return $this->redirectToRoute('dashboard');
        }
        if ($request->isMethod('POST')) {
            $this->checkCsrf($request);
            $invitation->team->add($this->me(), TeamRole::Member);
            $this->em->remove($invitation);
            $this->em->flush();

            return $this->redirectToRoute('team_show', ['id' => $invitation->team->getId()]);
        }

        return $this->render('team/accept.html.twig', ['team' => $invitation->team]);
    }

    #[Route('/members/{id<\d+>}/{action<promote|demote|remove>}', name: 'member_action', methods: ['POST'])]
    public function member(Membership $member, string $action, Request $request): Response
    {
        $team = $member->team;
        // Un membre peut toujours quitter le groupe
        if (!('remove' === $action && $member->user === $this->me())) {
            $this->denyAccessUnlessGranted('TEAM_MANAGE', $team);
        }
        $this->checkCsrf($request);
        $admins = $team->getMemberships()->filter(fn (Membership $m) => TeamRole::Admin === $m->role)->count();
        if ('promote' !== $action && TeamRole::Admin === $member->role && $admins < 2) {
            $this->addFlash('error', 'Le groupe doit garder au moins un administrateur.');

            return $this->redirectToRoute('team_show', ['id' => $team->getId()]);
        }
        $self = $member->user === $this->me();
        if ('remove' === $action) {
            $team->getMemberships()->removeElement($member);
            $this->em->remove($member);
            $this->forget($team, $member->user);
        } else {
            $member->role = 'promote' === $action ? TeamRole::Admin : TeamRole::Member;
        }
        $this->em->flush();

        return 'remove' === $action && $self ? $this->redirectToRoute('team_index') : $this->redirectToRoute('team_show', ['id' => $team->getId()]);
    }

    /** Un ancien membre ne reste ni invité ni responsable dans le groupe */
    private function forget(Team $team, User $user): void
    {
        foreach ($this->em->getRepository(Participation::class)->findBy(['user' => $user]) as $p) {
            if ($p->event->team === $team) {
                $p->event->getParticipations()->removeElement($p);
                $this->em->remove($p);
            }
        }
        foreach ($this->em->getRepository(Task::class)->findBy(['assignee' => $user]) as $task) {
            if ($task->parent()?->team === $team) {
                $task->assignee = null;
            }
        }
        foreach ($this->em->getRepository(Project::class)->findBy(['team' => $team, 'manager' => $user]) as $project) {
            $project->manager = null;
        }
    }
}
