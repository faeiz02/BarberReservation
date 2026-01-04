<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class CoinService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function addCoins(User $user, int $amount): void
    {
        $user->setCoins($user->getCoins() + $amount);
        $this->entityManager->flush();
    }

    public function removeCoins(User $user, int $amount): bool
    {
        if ($user->getCoins() < $amount) {
            return false;
        }

        $user->setCoins($user->getCoins() - $amount);
        $this->entityManager->flush();

        return true;
    }

    public function hasEnoughCoins(User $user, int $amount): bool
    {
        return $user->getCoins() >= $amount;
    }
}
