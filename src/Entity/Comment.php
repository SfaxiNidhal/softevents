<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Comment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'comments')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public Task $task,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public User $author,
        #[ORM\Column(type: 'text')]
        public string $body,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }
}
