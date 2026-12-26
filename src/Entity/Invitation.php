<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Invitation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    public \DateTimeImmutable $expiresAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public Team $team,
        #[ORM\Column(length: 180)]
        public string $email,
        #[ORM\Column(length: 64, unique: true)]
        public string $tokenHash,
    ) {
        $this->expiresAt = new \DateTimeImmutable('+7 days');
    }
}
