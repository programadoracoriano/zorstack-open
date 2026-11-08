<?php

namespace App\Service\Admin;

use App\Entity\User;
use App\Entity\UserProfile;
use App\Dto\Admin\User\UserEditInput;
use App\Dto\Admin\User\UserCreateInput;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserService
{
    public function __construct(
        private ObjectMapperInterface $mapper,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function createUser(UserCreateInput $userInput, User $user): User
    {
        $plainPassword = $userInput->password;
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword ?? '');
        $user->setEmail($userInput->email ?? '');
        $user->setPassword($hashedPassword);
        // Convert UserRoleEnum to string for setRoles
        $roleValue = $userInput->role !== null ? $userInput->role->value : 'ROLE_USER';
        $user->setRoles([$roleValue]);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $userProfile = $this->mapper->map($userInput, UserProfile::class);
        $userProfile->setUser($user);
        $this->entityManager->persist($userProfile);
        $this->entityManager->flush();

        return $user;
    }

    public function updateUser(UserProfile $userProfile, UserEditInput $userInput): UserProfile
    {
        $user = $userProfile->getUser();
        if (null === $user) {
            throw new \InvalidArgumentException('User profile must have an associated user');
        }
        // Convert UserRoleEnum to string for setRoles
        $roleValue = $userInput->role !== null ? $userInput->role->value : 'ROLE_USER';
        $user->setRoles([$roleValue]);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $this->mapper->map($userInput, $userProfile);
        $this->entityManager->persist($userProfile);
        $this->entityManager->flush();

        return $userProfile;
    }
}
