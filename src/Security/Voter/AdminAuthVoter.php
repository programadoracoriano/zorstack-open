<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Security\Trait\UserRolesTrait;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, ?User>
 */
class AdminAuthVoter extends Voter
{
    use UserRolesTrait;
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
}
