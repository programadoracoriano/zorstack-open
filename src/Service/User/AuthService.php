<?php

namespace App\Service\User;

use App\Dto\User\UserAuthInput;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthService
{
    public function __construct(private readonly EntityManagerInterface $entityManager, private readonly UserPasswordHasherInterface $passwordHasher, private readonly ObjectMapperInterface $mapper)
    {
    }

    public function createUser(UserAuthInput $userInput, string $role): User
    {
        $user = $this->mapper->map($userInput, User::class);
        $plainPassword = $user->getPassword();
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword ?? '');
        $user->setPassword($hashedPassword);
        $user->setRoles([$role]);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }
}
