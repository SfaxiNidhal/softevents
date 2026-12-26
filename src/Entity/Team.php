<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Un groupe (« Group » est un mot réservé en SQL) */
#[ORM\Entity]
class Team
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    public ?string $name = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 2000)]
    public ?string $description = null;

    /** @var Collection<int, Membership> */
    #[ORM\OneToMany(mappedBy: 'team', targetEntity: Membership::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $memberships;

    public function __construct() { $this->memberships = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }

    /** @return Collection<int, Membership> */
    public function getMemberships(): Collection { return $this->memberships; }

    public function membershipOf(User $user): ?Membership
    {
        foreach ($this->memberships as $m) {
            if ($m->user === $user) {
                return $m;
            }
        }

        return null;
    }

    /** @return User[] */
    public function members(): array
    {
        return array_values($this->memberships->map(fn (Membership $m) => $m->user)->toArray());
    }

    public function add(User $user, \App\Enum\TeamRole $role): Membership
    {
        $m = $this->membershipOf($user);
        if (!$m) {
            $m = new Membership($this, $user, $role);
            $this->memberships->add($m);
            $user->getMemberships()->add($m);
        }

        return $m;
    }
}
