<?php

namespace App\Entity;

use App\Enum\TaskStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Project
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank, Assert\Length(max: 150)]
    public ?string $name = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 5000)]
    public ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    public ?Team $team = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    public ?User $owner = null;

    /** Responsable du projet */
    #[ORM\ManyToOne]
    public ?User $manager = null;

    /** @var Collection<int, Task> */
    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Task::class, cascade: ['remove'])]
    private Collection $tasks;

    /** @var Collection<int, Event> */
    #[ORM\OneToMany(mappedBy: 'project', targetEntity: Event::class)]
    private Collection $events;

    public function __construct()
    {
        $this->tasks = new ArrayCollection();
        $this->events = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    /** @return Collection<int, Task> */
    public function getTasks(): Collection { return $this->tasks; }
    /** @return Collection<int, Event> */
    public function getEvents(): Collection { return $this->events; }

    public function progress(): int
    {
        $total = $this->tasks->count();

        return $total ? (int) floor(100 * $this->tasks->filter(fn (Task $t) => TaskStatus::Done === $t->status)->count() / $total) : 0;
    }

    public function __toString(): string { return (string) $this->name; }
}
