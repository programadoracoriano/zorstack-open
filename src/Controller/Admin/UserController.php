<?php

namespace App\Controller\Admin;

use App\Service\User\UserService;
use Symfony\Contracts\Translation\TranslatorInterface;
use App\Dto\User\UserEditInput;
use App\Dto\User\UserCreateInput;
use App\Form\User\UserCreateType;
use App\Form\User\UserEditType;
use App\Entity\UserProfile;
use App\Entity\User;
use App\Enum\UserRoleEnum;
use App\Security\Voter\AdminAuthVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Form\FormError;
use App\Repository\PostRepository;

class UserController extends AbstractController
{
    public function __construct(
        private readonly ObjectMapperInterface $objectMapper,
        private readonly UserService $userService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('/admin/users', name: 'admin_user_list')]
    #[IsGranted(AdminAuthVoter::VIEW_ADMIN_ONLY, message: 'admin.common.noPermissions')]
    public function index(): Response
    {
        return $this->render('admin/user/list.html.twig');
    }

    #[Route('/admin/users/create', name: 'admin_user_create')]
    #[IsGranted(AdminAuthVoter::VIEW_ADMIN_ONLY, message: 'admin.common.noPermissions')]
    public function create(Request $request): Response
    {
        $user = new User();
        $userInput = new UserCreateInput();
        $form = $this->createForm(UserCreateType::class, $userInput);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->userService->createUser($userInput, $user);
                $this->addFlash('success', $this->translator->trans('feedback.messages.userSuccessCreated'));
                return $this->redirectToRoute('admin_user_list');
            } catch (UniqueConstraintViolationException $e) {
                $form->get('email')->addError(new FormError('admin.users.emailAlreadyExists'));
            }
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/user/create.html.twig', [
            'form' => $form,
            'isCreate' => true,
        ], new Response(status: $status));
    }

    #[Route('/admin/users/{id}/edit', name: 'admin_user_edit')]
    #[IsGranted(AdminAuthVoter::VIEW_ADMIN_ONLY, message: 'admin.common.noPermissions')]
    public function edit(Request $request, UserProfile $userProfile): Response
    {
        $mappedUser = $this->objectMapper->map($userProfile, UserEditInput::class);

        if ($userProfile->getUser()) {
            $roles = $userProfile->getUser()->getRoles();
            $roleString = current(array_filter($roles, fn ($role) => $role !== 'ROLE_USER')) ?: 'ROLE_USER';
            $mappedUser->role = UserRoleEnum::from($roleString);
        }

        $form = $this->createForm(UserEditType::class, $mappedUser);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->userService->updateUser($userProfile, $mappedUser);
            $this->addFlash('success', $this->translator->trans('feedback.messages.userSuccessUpdated'));
            return $this->redirectToRoute('admin_user_list');
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/user/edit.html.twig', [
            'form' => $form,
            'user' => $userProfile,
        ], new Response(status: $status));
    }

    #[Route('/admin/users/{id}/details', name: 'admin_user_details')]
    #[IsGranted(AdminAuthVoter::VIEW_ADMIN_ONLY, message: 'admin.common.noPermissions')]
    public function details(UserProfile $userProfile, PostRepository $postRepository): Response
    {
        $user = $userProfile->getUser();
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        $lastPosts = $postRepository->findBy(
            ['author' => $user],
            ['createdAt' => 'DESC'],
            3
        );

        $totalPosts = $postRepository->count(['author' => $user]);

        return $this->render('admin/user/details.html.twig', [
            'userProfile' => $userProfile,
            'lastPosts' => $lastPosts,
            'totalPosts' => $totalPosts,
        ]);
    }
}
