<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/** Jetons à usage unique : seule leur empreinte est enregistrée */
class Tokens
{
    public function __construct(private EntityManagerInterface $em) {}

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function issue(User $user, string $purpose, string $lifetime): string
    {
        $token = bin2hex(random_bytes(32));
        $user->tokenHash = self::hash($token);
        $user->tokenPurpose = $purpose;
        $user->tokenExpiresAt = new \DateTimeImmutable($lifetime);
        $this->em->flush();

        return $token;
    }

    public function find(string $token, string $purpose): ?User
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['tokenHash' => self::hash($token), 'tokenPurpose' => $purpose]);

        return $user && $user->tokenExpiresAt > new \DateTimeImmutable() ? $user : null;
    }

    public function consume(User $user): void
    {
        $user->tokenHash = $user->tokenPurpose = $user->tokenExpiresAt = null;
    }
}
