<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[UniqueEntity('name', message: 'Cette catégorie existe déjà.')]
class Category
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 70, unique: true)]
    #[Assert\NotBlank, Assert\Length(max: 70)]
    public ?string $name = null;

    public function getId(): ?int { return $this->id; }
    public function __toString(): string { return (string) $this->name; }
}
