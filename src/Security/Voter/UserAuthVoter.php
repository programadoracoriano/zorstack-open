<?php

namespace App\Security\Voter;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

/**
 * @extends Voter<string, ?User>
 */
class UserAuthVoter extends Voter
{
    public const CREATE = 'ADMIN_CREATE';
    public const VIEW = 'ADMIN_VIEW';
    public const VIEW_ADMIN_ONLY = 'ADMIN_VIEW_ADMIN_ONLY';
    public const EDIT = 'ADMIN_EDIT';
    public const DELETE = 'ADMIN_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [
            self::VIEW,
            self::CREATE,
            self::VIEW_ADMIN_ONLY,
            self::EDIT,
            self::DELETE,
        ], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::VIEW, self::CREATE, self::EDIT => $this->canManageUsers($user),
            self::VIEW_ADMIN_ONLY, self::DELETE => $this->isAdmin($user),
            default => false,
        };
    }

    private function canManageUsers(User $user): bool
    {
        return $this->isAdmin($user) || $this->isStaff($user);
    }

    private function isAdmin(User $user): bool
    {
        return in_array('ROLE_ADMIN', $user->getRoles(), true);
    }

    private function isStaff(User $user): bool
    {
        return in_array('ROLE_STAFF', $user->getRoles(), true);
    }
}
