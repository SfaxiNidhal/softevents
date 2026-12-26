<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Event;
use App\Entity\Project;
use App\Entity\Task;
use App\Enum\TaskStatus;
use App\Form\TaskType;
use App\Service\Notifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TaskController extends BaseController
{
    public function __construct(private EntityManagerInterface $em, private Notifier $notifier) {}

    #[Route('/projects/{id<\d+>}/tasks/new', name: 'task_new_project')]
    public function newInProject(Project $project, Request $request): Response
    {
        $task = new Task();
        $task->project = $project;

        return $this->form($task, $request, 'Nouvelle tâche');
    }

    #[Route('/events/{id<\d+>}/tasks/new', name: 'task_new_event')]
    public function newInEvent(Event $event, Request $request): Response
    {
        $task = new Task();
        $task->event = $event;

        return $this->form($task, $request, 'Nouvelle tâche');
    }

    #[Route('/tasks/{id<\d+>}/edit', name: 'task_edit')]
    public function edit(Task $task, Request $request): Response
    {
        return $this->form($task, $request, 'Modifier la tâche');
    }

    private function form(Task $task, Request $request, string $title): Response
    {
        $this->denyAccessUnlessGranted('TASK_MANAGE', $task);
        $parent = $task->parent();
        $before = [$task->assignee, $task->dueAt];
        $form = $this->createForm(TaskType::class, $task, ['people' => $parent->team?->members() ?? [$parent->owner]]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($before[1] != $task->dueAt) {
                $task->reminderSentAt = null;
            }
            $this->em->persist($task);
            $this->em->flush();
            if ($task->assignee && $task->assignee !== $before[0] && $task->assignee !== $this->me()) {
                $this->notifier->taskAssigned($task);
            }

            return $this->redirectToRoute('task_show', ['id' => $task->getId()]);
        }

        return $this->render('task/form.html.twig', ['form' => $form, 'title' => $title]);
    }

    #[Route('/tasks/{id<\d+>}', name: 'task_show')]
    public function show(Task $task): Response
    {
        $this->denyAccessUnlessGranted('TASK_VIEW', $task);

        return $this->render('task/show.html.twig', ['task' => $task, 'statuses' => TaskStatus::cases()]);
    }

    #[Route('/tasks/{id<\d+>}/status', name: 'task_status', methods: ['POST'])]
    public function status(Task $task, Request $request): Response
    {
        $this->denyAccessUnlessGranted('TASK_STATUS', $task);
        $this->checkCsrf($request);
        if ($status = TaskStatus::tryFrom((string) $request->request->get('status'))) {
            $task->status = $status;
            $this->em->flush();
        }

        return $this->redirectToRoute('task_show', ['id' => $task->getId()]);
    }

    #[Route('/tasks/{id<\d+>}/comment', name: 'task_comment', methods: ['POST'])]
    public function comment(Task $task, Request $request): Response
    {
        $this->denyAccessUnlessGranted('TASK_VIEW', $task);
        $this->checkCsrf($request);
        $body = trim((string) $request->request->get('body'));
        if ('' !== $body) {
            $this->em->persist(new Comment($task, $this->me(), mb_substr($body, 0, 2000)));
            $this->em->flush();
        }

        return $this->redirectToRoute('task_show', ['id' => $task->getId()]);
    }

    #[Route('/tasks/{id<\d+>}/delete', name: 'task_delete', methods: ['POST'])]
    public function delete(Task $task, Request $request): Response
    {
        $this->denyAccessUnlessGranted('TASK_MANAGE', $task);
        $this->checkCsrf($request);
        $parent = $task->parent();
        $route = $task->project ? 'project_show' : 'event_show';
        $this->em->remove($task);
        $this->em->flush();

        return $this->redirectToRoute($route, ['id' => $parent->getId()]);
    }
}
