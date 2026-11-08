<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Entity\UserProfile;
use App\Enum\UserRoleEnum;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin', name: 'api_admin_')]
class AdminApiController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private string $adminApiCreateUserEnabled,
    ) {
    }

    #[Route('/users', name: 'create_user', methods: ['POST'])]
    public function createUserApi(Request $request): JsonResponse
    {
        // Security check: endpoint must be explicitly enabled
        if ($this->adminApiCreateUserEnabled !== 'true') {
            return new JsonResponse(
                ['error' => 'API endpoint is disabled for security reasons'],
                Response::HTTP_FORBIDDEN
            );
        }

        try {
            $data = json_decode($request->getContent(), true);
            if (!is_array($data)) {
                return new JsonResponse(
                    ['error' => 'Invalid JSON body'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Validate required fields and ensure they are strings
            $requiredFields = ['email', 'firstName', 'lastName', 'username', 'password'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || !is_string($data[$field]) || empty($data[$field])) {
                    return new JsonResponse(
                        ['error' => "Missing or invalid required field: $field"],
                        Response::HTTP_BAD_REQUEST
                    );
                }
            }

            $email = $data['email'];
            $firstName = $data['firstName'];
            $lastName = $data['lastName'];
            $username = $data['username'];
            $password = $data['password'];
            $role = isset($data['role']) && is_string($data['role']) ? $data['role'] : 'ROLE_ADMIN';

            // Validate role
            try {
                $roleEnum = UserRoleEnum::tryFrom($role);
                if (!$roleEnum) {
                    throw new \InvalidArgumentException();
                }
            } catch (\Exception $e) {
                return new JsonResponse(
                    ['error' => "Invalid role: {$role}. Valid roles: ROLE_ADMIN, ROLE_STAFF, ROLE_EDITOR, ROLE_USER"],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Check if email already exists
            $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($existingUser) {
                return new JsonResponse(
                    ['error' => 'User with this email already exists'],
                    Response::HTTP_CONFLICT
                );
            }

            // Create User entity
            $user = new User();
            $user->setEmail($email);
            $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);
            $user->setRoles([$role]);

            // Create UserProfile entity
            $userProfile = new UserProfile();
            $userProfile->setFirstName($firstName);
            $userProfile->setLastName($lastName);
            $userProfile->setUsername($username);
            $userProfile->setUser($user);

            // Persist and flush
            $this->entityManager->persist($user);
            $this->entityManager->persist($userProfile);
            $this->entityManager->flush();

            return new JsonResponse(
                [
                    'message' => 'User created successfully',
                    'user' => [
                        'id' => $user->getId(),
                        'email' => $user->getEmail(),
                        'firstName' => $userProfile->getFirstName(),
                        'lastName' => $userProfile->getLastName(),
                        'username' => $userProfile->getUsername(),
                        'role' => $role,
                    ],
                ],
                Response::HTTP_CREATED
            );
        } catch (UniqueConstraintViolationException $e) {
            return new JsonResponse(
                ['error' => 'Email already exists'],
                Response::HTTP_CONFLICT
            );
        } catch (\Exception $e) {
            return new JsonResponse(
                ['error' => 'Failed to create user: ' . $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
