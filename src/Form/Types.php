<?php

namespace App\Form;

use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Validator\Constraints as Assert;

final class Types
{
    public static function newPassword(): array
    {
        return [RepeatedType::class, [
            'type' => PasswordType::class,
            'mapped' => false,
            'invalid_message' => 'Les deux mots de passe diffèrent.',
            'first_options' => ['label' => 'Mot de passe (12 caractères minimum)'],
            'second_options' => ['label' => 'Confirmation'],
            'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 12, max: 4096)],
        ]];
    }
}
