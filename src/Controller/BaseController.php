<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

abstract class BaseController extends AbstractController
{
    protected function me(): User
    {
        /** @var User $u */
        $u = $this->getUser();

        return $u;
    }

    /** Toute action qui modifie des données exige POST et un jeton CSRF */
    protected function checkCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid('action', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /** @return \App\Entity\Team[] */
    protected function myTeams(): array
    {
        return array_values($this->me()->getMemberships()->map(fn ($m) => $m->team)->toArray());
    }
}
