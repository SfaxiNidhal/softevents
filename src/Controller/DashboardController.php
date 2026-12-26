<?php

namespace App\Controller;

use App\Service\Visible;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends BaseController
{
    #[Route('/', name: 'dashboard')]
    public function index(Visible $visible): Response
    {
        return $this->render('dashboard/index.html.twig', [
            'events' => \array_slice($visible->events($this->me(), new \DateTimeImmutable()), 0, 6),
            'tasks' => $visible->myTasks($this->me()),
            'projects' => $visible->projects($this->me()),
        ]);
    }
}
