<?php

namespace App\Controller;

use App\Entity\Project;
use App\Form\ProjectType;
use App\Service\Visible;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProjectController extends BaseController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('/projects', name: 'project_index')]
    public function index(Visible $visible): Response
    {
        return $this->render('project/index.html.twig', ['projects' => $visible->projects($this->me())]);
    }

    #[Route('/projects/new', name: 'project_new')]
    public function new(Request $request): Response
    {
        $project = new Project();
        $project->owner = $this->me();
        $form = $this->createForm(ProjectType::class, $project, ['teams' => $this->myTeams()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $project->manager = $this->me();
            $this->em->persist($project);
            $this->em->flush();

            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/form.html.twig', ['form' => $form, 'title' => 'Nouveau projet']);
    }

    #[Route('/projects/{id<\d+>}', name: 'project_show')]
    public function show(Project $project): Response
    {
        $this->denyAccessUnlessGranted('VIEW', $project);

        return $this->render('project/show.html.twig', ['project' => $project]);
    }

    #[Route('/projects/{id<\d+>}/edit', name: 'project_edit')]
    public function edit(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted('MANAGE', $project);
        // Le groupe ne change pas après la création ; le responsable est choisi parmi ses membres
        $form = $this->createForm(ProjectType::class, $project, ['people' => $project->team?->members() ?? [$project->owner]]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/form.html.twig', ['form' => $form, 'title' => 'Modifier le projet']);
    }

    #[Route('/projects/{id<\d+>}/delete', name: 'project_delete', methods: ['POST'])]
    public function delete(Project $project, Request $request): Response
    {
        $this->denyAccessUnlessGranted('DELETE', $project);
        $this->checkCsrf($request);
        $this->em->remove($project);
        $this->em->flush();

        return $this->redirectToRoute('project_index');
    }
}
