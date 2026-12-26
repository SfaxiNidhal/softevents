<?php

namespace App\Controller;

use App\Entity\Event;
use App\Enum\Rsvp;
use App\Form\EventType;
use App\Security\Access;
use App\Service\Ics;
use App\Service\Notifier;
use App\Service\Visible;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;

class EventController extends BaseController
{
    public function __construct(private EntityManagerInterface $em, private Notifier $notifier, #[Autowire('%upload_dir%')] private string $uploadDir) {}

    #[Route('/events', name: 'event_index')]
    public function index(Visible $visible): Response
    {
        return $this->render('event/index.html.twig', ['events' => $visible->events($this->me())]);
    }

    private function save(Event $event, FormInterface $form): bool
    {
        // Un projet ne peut accueillir que des événements du même groupe
        if ($event->project && $event->project->team !== $event->team) {
            $form->addError(new FormError('Le projet choisi appartient à un autre groupe.'));
        }
        if (!$form->isValid()) {
            return false;
        }
        if ($file = $form->get('file')->getData()) {
            $this->removeFile($event);
            $name = bin2hex(random_bytes(20)).'.pdf'; // jamais le nom envoyé par le navigateur
            $file->move($this->uploadDir, $name);
            $event->attachment = $name;
        }
        $this->em->persist($event);
        $this->em->flush();

        return true;
    }

    private function removeFile(Event $event): void
    {
        if ($event->attachment && is_file($path = $this->uploadDir.'/'.$event->attachment)) {
            unlink($path);
        }
    }

    #[Route('/events/new', name: 'event_new')]
    public function new(Request $request, Visible $visible): Response
    {
        $event = new Event();
        $event->owner = $this->me();
        $projects = array_values(array_filter($visible->projects($this->me()), fn ($p) => Access::view($p, $this->me())));
        $form = $this->createForm(EventType::class, $event, ['teams' => $this->myTeams(), 'projects' => $projects]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $this->save($event, $form)) {
            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        return $this->render('event/form.html.twig', ['form' => $form, 'title' => 'Nouvel événement']);
    }

    #[Route('/events/{id<\d+>}', name: 'event_show')]
    public function show(Event $event, Ics $ics): Response
    {
        $this->denyAccessUnlessGranted('VIEW', $event);

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'google' => $ics->googleUrl($event),
            'outlook' => $ics->outlookUrl($event),
            'candidates' => array_filter($event->team?->members() ?? [], fn ($u) => !$event->participationOf($u)),
        ]);
    }

    #[Route('/events/{id<\d+>}/edit', name: 'event_edit')]
    public function edit(Event $event, Request $request): Response
    {
        $this->denyAccessUnlessGranted('MANAGE', $event);
        $before = [$event->startAt, $event->endAt, $event->status, $event->location];
        $projects = $event->team ? $this->em->getRepository(\App\Entity\Project::class)->findBy(['team' => $event->team]) : $this->em->getRepository(\App\Entity\Project::class)->findBy(['team' => null, 'owner' => $event->owner]);
        $form = $this->createForm(EventType::class, $event, ['projects' => $projects]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $this->save($event, $form)) {
            if ($before != [$event->startAt, $event->endAt, $event->status, $event->location]) {
                $event->reminderSentAt = null;
                $this->em->flush();
                foreach ($event->getParticipations() as $p) {
                    $this->notifier->eventChanged($event, $p->user);
                }
            }

            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        return $this->render('event/form.html.twig', ['form' => $form, 'title' => 'Modifier l\'événement']);
    }

    #[Route('/events/{id<\d+>}/delete', name: 'event_delete', methods: ['POST'])]
    public function delete(Event $event, Request $request): Response
    {
        $this->denyAccessUnlessGranted('DELETE', $event);
        $this->checkCsrf($request);
        $this->removeFile($event);
        $this->em->remove($event);
        $this->em->flush();

        return $this->redirectToRoute('event_index');
    }

    #[Route('/events/{id<\d+>}/invite', name: 'event_invite', methods: ['POST'])]
    public function invite(Event $event, Request $request): Response
    {
        $this->denyAccessUnlessGranted('MANAGE', $event);
        $this->checkCsrf($request);
        $ids = array_map('intval', $request->request->all('users'));
        $new = [];
        // Seuls les membres du groupe peuvent être invités
        foreach ($event->team?->members() ?? [] as $user) {
            if (\in_array($user->getId(), $ids, true) && $event->invite($user)) {
                $new[] = $user;
            }
        }
        $this->em->flush();
        foreach ($new as $user) {
            $this->notifier->eventInvitation($event, $user);
        }
        $this->addFlash('success', \count($new).' invitation(s) envoyée(s).');

        return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
    }

    #[Route('/events/{id<\d+>}/answer/{answer<yes|no>}', name: 'event_answer', methods: ['POST'])]
    public function answer(Event $event, string $answer, Request $request): Response
    {
        $this->denyAccessUnlessGranted('VIEW', $event);
        $this->checkCsrf($request);
        if (!$p = $event->participationOf($this->me())) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas invité.');
        }
        $p->answer = Rsvp::from($answer);
        $this->em->flush();

        return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
    }

    #[Route('/events/{id<\d+>}/calendar.ics', name: 'event_ics')]
    public function ics(Event $event, Ics $ics): Response
    {
        $this->denyAccessUnlessGranted('VIEW', $event);

        return new Response($ics->render([$event]), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => 'attachment; filename="evenement-'.$event->getId().'.ics"']);
    }

    #[Route('/events/{id<\d+>}/attachment', name: 'event_attachment')]
    public function attachment(Event $event): Response
    {
        $this->denyAccessUnlessGranted('VIEW', $event);
        if (!$event->attachment || !is_file($path = $this->uploadDir.'/'.basename($event->attachment))) {
            throw $this->createNotFoundException();
        }

        return (new BinaryFileResponse($path))->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'piece-jointe.pdf');
    }
}
