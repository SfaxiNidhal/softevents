<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\Ics;
use App\Service\Visible;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CalendarController extends BaseController
{
    #[Route('/calendar', name: 'calendar')]
    public function month(Request $request, Visible $visible): Response
    {
        $m = (string) $request->query->get('month');
        $first = new \DateTimeImmutable((preg_match('/^(19|20)\d\d-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m')).'-01');
        $start = $first->modify('-'.($first->format('N') - 1).' days');
        $events = $visible->events($this->me(), $start, $start->modify('+42 days'));
        $days = [];
        for ($i = 0; $i < 42; ++$i) {
            $day = $start->modify("+$i days");
            $next = $day->modify('+1 day');
            $days[] = ['date' => $day, 'events' => array_filter($events, fn ($e) => $e->startAt < $next && $e->endAt > $day)];
        }

        return $this->render('calendar/month.html.twig', ['first' => $first, 'days' => $days]);
    }

    /** Flux d'abonnement : l'agenda externe n'a pas de session, le jeton secret fait foi */
    #[Route('/calendar/feed/{token<[a-f0-9]{64}>}.ics', name: 'calendar_feed')]
    public function feed(string $token, EntityManagerInterface $em, Visible $visible, Ics $ics): Response
    {
        $user = $em->getRepository(User::class)->findOneBy(['feedToken' => $token]);
        if (!$user || !$user->active) {
            throw $this->createNotFoundException();
        }

        return new Response($ics->render($visible->events($user, new \DateTimeImmutable('-3 months'), null, false), 'SoftEvents'), 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }
}
