<?php

namespace App\Security\Voter;

use App\Entity\Barber;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class BarberVoter extends Voter
{
    public const EDIT = 'BARBER_EDIT';
    public const DELETE = 'BARBER_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof Barber;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Barber $barber */
        $barber = $subject;

        return match($attribute) {
            self::EDIT, self::DELETE => $barber->getUser() === $user,
            default => false,
        };
    }
}
