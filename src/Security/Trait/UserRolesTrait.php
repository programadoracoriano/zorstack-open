<?php

namespace App\Security\Trait;

use App\Entity\User;

trait UserRolesTrait
{
    private function isAdmin(User $user): bool
    {
        return in_array('ROLE_ADMIN', $user->getRoles(), true);
    }

    private function isStaff(User $user): bool
    {
        return in_array('ROLE_STAFF', $user->getRoles(), true);
    }

    private function isUser(User $user): bool
    {
        return in_array('ROLE_USER', $user->getRoles(), true);
    }

    private function isEditor(User $user): bool
    {
        return in_array('ROLE_EDITOR', $user->getRoles(), true);
    }

    private function allUsers(User $user): bool
    {
        return $this->isAdmin($user) || $this->isStaff($user) || $this->isUser($user) || $this->isEditor($user);
    }

    private function canManageUsers(User $user): bool
    {
        return $this->isAdmin($user) || $this->isStaff($user);
    }
}
