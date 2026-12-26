<?php

namespace App\Entity;

use App\Enum\EventStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(columns: ['start_at'])]
class Event
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank, Assert\Length(max: 150)]
    public ?string $title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 5000)]
    public ?string $description = null;

    #[ORM\Column(length: 200, nullable: true)]
    #[Assert\Length(max: 200)]
    public ?string $location = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La date de début est obligatoire.')]
    public ?\DateTimeImmutable $startAt = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La date de fin est obligatoire.')]
    #[Assert\GreaterThan(propertyPath: 'startAt', message: 'La fin doit être après le début.')]
    public ?\DateTimeImmutable $endAt = null;

    #[ORM\Column(length: 12, enumType: EventStatus::class)]
    public EventStatus $status = EventStatus::Planned;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Category $category = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    public ?Team $team = null;

    #[ORM\ManyToOne(inversedBy: 'events')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Project $project = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    public ?User $owner = null;

    /** Nom du fichier PDF, rangé hors du dossier public */
    #[ORM\Column(length: 80, nullable: true)]
    public ?string $attachment = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $reminderSentAt = null;

    /** @var Collection<int, Participation> */
    #[ORM\OneToMany(mappedBy: 'event', targetEntity: Participation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $participations;

    /** @var Collection<int, Task> */
    #[ORM\OneToMany(mappedBy: 'event', targetEntity: Task::class, cascade: ['remove'])]
    private Collection $tasks;

    public function __construct()
    {
        $this->participations = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    /** @return Collection<int, Participation> */
    public function getParticipations(): Collection { return $this->participations; }
    /** @return Collection<int, Task> */
    public function getTasks(): Collection { return $this->tasks; }

    public function participationOf(User $user): ?Participation
    {
        foreach ($this->participations as $p) {
            if ($p->user === $user) {
                return $p;
            }
        }

        return null;
    }

    public function invite(User $user): ?Participation
    {
        if ($this->participationOf($user)) {
            return null;
        }
        $this->participations->add($p = new Participation($this, $user));

        return $p;
    }
}
