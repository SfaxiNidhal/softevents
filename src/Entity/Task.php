<?php

namespace App\Entity;

use App\Enum\TaskStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Task
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank, Assert\Length(max: 150)]
    public ?string $title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 5000)]
    public ?string $description = null;

    #[ORM\Column(length: 8, enumType: TaskStatus::class)]
    public TaskStatus $status = TaskStatus::Todo;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $dueAt = null;

    #[ORM\ManyToOne]
    public ?User $assignee = null;

    #[ORM\ManyToOne(inversedBy: 'tasks')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    public ?Project $project = null;

    #[ORM\ManyToOne(inversedBy: 'tasks')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    public ?Event $event = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $reminderSentAt = null;

    /** @var Collection<int, Comment> */
    #[ORM\OneToMany(mappedBy: 'task', targetEntity: Comment::class, cascade: ['remove'])]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $comments;

    public function __construct() { $this->comments = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    /** @return Collection<int, Comment> */
    public function getComments(): Collection { return $this->comments; }
    public function parent(): Project|Event|null { return $this->project ?? $this->event; }
    public function late(): bool { return $this->dueAt && TaskStatus::Done !== $this->status && $this->dueAt < new \DateTimeImmutable(); }
}
