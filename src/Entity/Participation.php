<?php

namespace App\Entity;

use App\Enum\Rsvp;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['event_id', 'user_id'])]
class Participation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8, enumType: Rsvp::class)]
    public Rsvp $answer = Rsvp::Pending;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'participations')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public Event $event,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public User $user,
    ) {
    }
}
