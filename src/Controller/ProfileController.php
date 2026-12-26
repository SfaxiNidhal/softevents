<?php

namespace App\Controller;

use App\Form\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

class ProfileController extends BaseController
{
    #[Route('/profile', name: 'profile')]
    public function index(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $form = $this->createFormBuilder()
            ->add('current', PasswordType::class, ['label' => 'Mot de passe actuel', 'constraints' => [new UserPassword(message: 'Mot de passe actuel incorrect.')]])
            ->add('password', ...Types::newPassword())
            ->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->me();
            $user->setPassword($hasher->hashPassword($user, $form->get('password')->getData()));
            $em->flush();
            $this->addFlash('success', 'Mot de passe modifié : reconnectez-vous.');

            return $this->redirectToRoute('login');
        }

        return $this->render('profile/index.html.twig', ['form' => $form]);
    }

    #[Route('/profile/feed', name: 'profile_feed', methods: ['POST'])]
    public function renewFeed(Request $request, EntityManagerInterface $em): Response
    {
        $this->checkCsrf($request);
        $this->me()->renewFeedToken();
        $em->flush();
        $this->addFlash('success', 'Nouveau lien d\'agenda créé ; l\'ancien ne fonctionne plus.');

        return $this->redirectToRoute('profile');
    }
}
