<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends BaseController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('/admin', name: 'admin')]
    public function index(Request $request): Response
    {
        $category = new Category();
        $form = $this->createFormBuilder($category)->add('name', null, ['label' => 'Nouvelle catégorie', 'empty_data' => ''])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($category);
            $this->em->flush();

            return $this->redirectToRoute('admin');
        }

        return $this->render('admin/index.html.twig', [
            'form' => $form,
            'users' => $this->em->getRepository(User::class)->findBy([], ['name' => 'ASC']),
            'categories' => $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/admin/users/{id<\d+>}/toggle', name: 'admin_user_toggle', methods: ['POST'])]
    public function toggle(User $user, Request $request): Response
    {
        $this->checkCsrf($request);
        if ($user === $this->me()) {
            $this->addFlash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        } else {
            $user->active = !$user->active;
            $this->em->flush();
        }

        return $this->redirectToRoute('admin');
    }

    #[Route('/admin/categories/{id<\d+>}/delete', name: 'admin_category_delete', methods: ['POST'])]
    public function deleteCategory(Category $category, Request $request): Response
    {
        $this->checkCsrf($request);
        $this->em->remove($category); // les événements concernés restent, sans catégorie
        $this->em->flush();

        return $this->redirectToRoute('admin');
    }
}
