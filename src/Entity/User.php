<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
#[UniqueEntity('email', message: 'Cette adresse est déjà utilisée.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, EquatableInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
    private string $email = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    private string $name = '';

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column]
    public bool $admin = false;

    #[ORM\Column]
    public bool $verified = false;

    #[ORM\Column]
    public bool $active = true;

    /** Empreinte SHA-256 du jeton à usage unique (vérification ou réinitialisation) */
    #[ORM\Column(length: 64, nullable: true)]
    public ?string $tokenHash = null;

    #[ORM\Column(length: 10, nullable: true)]
    public ?string $tokenPurpose = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $tokenExpiresAt = null;

    /** Jeton secret du flux d'agenda personnel */
    #[ORM\Column(length: 64, unique: true)]
    private string $feedToken;

    /** @var Collection<int, Membership> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Membership::class)]
    private Collection $memberships;

    public function __construct()
    {
        $this->memberships = new ArrayCollection();
        $this->renewFeedToken();
    }

    public function getId(): ?int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(?string $email): self { $this->email = mb_strtolower(trim((string) $email)); return $this; }
    public function getName(): string { return $this->name; }
    public function setName(?string $name): self { $this->name = trim((string) $name); return $this; }
    public function getPassword(): string { return $this->password; }
    public function setPassword(string $hash): self { $this->password = $hash; return $this; }
    public function getFeedToken(): string { return $this->feedToken; }
    public function renewFeedToken(): void { $this->feedToken = bin2hex(random_bytes(32)); }
    public function getUserIdentifier(): string { return $this->email; }
    public function getRoles(): array { return $this->admin ? ['ROLE_ADMIN', 'ROLE_USER'] : ['ROLE_USER']; }
    public function eraseCredentials(): void {}

    /** @return Collection<int, Membership> */
    public function getMemberships(): Collection { return $this->memberships; }

    /** Déconnecte la session si le compte change (mot de passe, droits, désactivation) */
    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self && $user->email === $this->email && $user->password === $this->password
            && $user->admin === $this->admin && $user->active === $this->active;
    }

    public function __toString(): string { return $this->name; }
}
