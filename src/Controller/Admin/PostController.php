<?php

namespace App\Controller\Admin;

use App\Dto\Post\PostInput;
use App\Entity\Post;
use App\Form\Post\PostType;
use App\Security\Voter\UserAuthVoter;
use App\Service\Post\PostService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\RedirectResponse;

class PostController extends AbstractController
{
    public function __construct(
        private readonly PostService $postService,
        private readonly ObjectMapperInterface $objectMapper,
        private readonly TranslatorInterface $translator
    ) {
    }



    #[Route('/admin/posts', name: 'admin_post_list', methods: ['GET'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function listPosts(): Response
    {
        return $this->render('admin/post/list.html.twig');
    }

    #[Route('/admin/posts/create', name: 'admin_create_post', methods: ['POST', 'GET'])]
    #[IsGranted(UserAuthVoter::CREATE, message: 'admin.common.noPermissions')]
    public function createPost(PostInput $post, Request $request): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $courseId = $request->query->get('courseId');
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $imageFile */
                $imageFile = $form->get('imageFile')->getData();
                $this->postService->createPost($post, $imageFile, $user, $courseId);
                $this->addFlash('success', $this->translator->trans('feedback.messages.postSuccessCreated'));
                if ($courseId) {
                    return $this->redirectToRoute('admin_courses_detail', ['id' => $courseId]);
                }
                return $this->redirectToRoute('admin_post_list');
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/post/create_edit.html.twig', [
            'controller_name' => 'PostController',
            'form' => $form,
            'isCreate' => true
        ], new Response(status:$status));
    }

    #[Route('/admin/posts/{id}/edit', name: 'admin_post_edit', methods: ['POST', 'GET'])]
    #[IsGranted(UserAuthVoter::EDIT, message: 'admin.common.noPermissions')]
    public function updatePost(Request $request, Post $post, PostInput $postInput): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $mappedPost = $this->objectMapper->map($post, $postInput);
        $form = $this->createForm(PostType::class, $mappedPost);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $imageFile */
                $imageFile = $form->get('imageFile')->getData();
                $this->postService->updatePost($post, $mappedPost, $imageFile, $user);
                $this->addFlash('success', $this->translator->trans('feedback.messages.postSuccessUpdated'));
                return $this->redirectToRoute('admin_post_list');
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/post/create_edit.html.twig', [
            'controller_name' => 'PostController',
            'form' => $form,
            'post' => $post,
            'isCreate' => false
        ], new Response(status: $status));
    }

    #[Route('/admin/posts/{id}', name: 'admin_post_details', methods: ['GET'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function postDetails(Post $post): Response
    {
        return $this->render('admin/post/preview.html.twig', [
            'post' => $post,
        ]);
    }

    #[Route('/admin/posts/{id}/delete', name: 'admin_post_delete', methods: ['POST'])]
    #[IsGranted(UserAuthVoter::DELETE, message: 'admin.common.noPermissions')]
    public function deletePost(Request $request, Post $post): RedirectResponse
    {
        $courseId = $request->query->get('courseId');
        $token = $request->request->get('_token');
        $tokenString = is_string($token) ? $token : null;
        if ($this->isCsrfTokenValid('delete' . $post->getId(), $tokenString)) {
            try {
                $this->postService->deletePost($post);
                $this->addFlash('success', $this->translator->trans('feedback.messages.postSuccessDeleted'));
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        return $this->redirectToRoute('admin_post_list');
    }

    #[Route('/admin/posts/{id}/move/{direction}', name: 'admin_post_move', methods: ['POST'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function move(Post $post, string $direction, PostService $postService): Response
    {
        $postService->movePost($post, $direction);

        $course = $post->getCourse();
        if (!$course) {
            return $this->redirectToRoute('admin_courses_list');
        }

        return $this->redirectToRoute('admin_courses_detail', ['id' => $course->getId()]);
    }


}
