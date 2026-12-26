<?php

declare(strict_types=1);

namespace App\Security;

use App\Model\Person;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class PersonVoter extends Voter
{
    public const string CREATE = 'PERSON_CREATE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::CREATE && $subject instanceof Person;
    }

    /**
     * Vote only exists since Symfony 7.3 but is part of the signature required by Symfony 8
     */
    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        return $subject->getName() === 'Walter';
    }
}
