<?php

namespace App\Controller\Admin\Post;

use App\Dto\Admin\Post\PostInput;
use App\Entity\Post;
use App\Form\Admin\PostType;
use App\Security\Voter\UserAuthVoter;
use App\Service\Admin\PostService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PostController extends AbstractController
{
    public function __construct(private readonly PostService $postService, private readonly ObjectMapperInterface $objectMapper)
    {
    }



    #[Route('admin/posts', name: 'admin_post_list', methods: ['GET'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function listPosts(): Response
    {
        return $this->render('admin/post/list.html.twig');
    }

    #[Route('admin/posts/create', name: 'admin_create_post', methods: ['POST', 'GET'])]
    #[IsGranted(UserAuthVoter::CREATE, message: 'admin.common.noPermissions')]
    public function createPost(PostInput $post, Request $request): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $courseId = $request->query->get('courseId');
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            $this->postService->createPost($post, $imageFile, $user, $courseId);
            if ($courseId) {
                return $this->redirectToRoute('admin_courses_detail', ['id' => $courseId]);
            }
            return $this->redirectToRoute('admin_post_list');
        }
        return $this->render('admin/post/create.html.twig', [
            'controller_name' => 'PostController',
            'form' => $form->createView(),
            'isCreate' => true
        ]);
    }

    #[Route('admin/posts/{id}/edit', name: 'admin_post_edit', methods: ['POST', 'GET'])]
    #[IsGranted(UserAuthVoter::EDIT, message: 'admin.common.noPermissions')]
    public function updatePost(Request $request, Post $post, PostInput $postInput): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $mappedPost = $this->objectMapper->map($post, $postInput);
        $form = $this->createForm(PostType::class, $mappedPost);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            $this->postService->updatePost($post, $mappedPost, $imageFile, $user);
            return $this->redirectToRoute('admin_post_list');
        }
        return $this->render('admin/post/create.html.twig', [
            'controller_name' => 'PostController',
            'form' => $form->createView(),
            'post' => $post,
            'isCreate' => false
        ]);
    }

    #[Route('admin/posts/{id}', name: 'admin_post_details', methods: ['GET'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function postDetails(Post $post): Response
    {
        return $this->render('admin/post/preview.html.twig', [
            'post' => $post,
        ]);
    }

    #[Route('admin/posts/{id}/delete', name: 'admin_post_delete', methods: ['POST'])]
    #[IsGranted(UserAuthVoter::DELETE, message: 'admin.common.noPermissions')]
    public function deletePost(Request $request, Post $post): Response
    {
        $courseId = $request->query->get('courseId');
        $token = $request->request->get('_token');
        $tokenString = is_string($token) ? $token : null;
        if ($this->isCsrfTokenValid('delete' . $post->getId(), $tokenString)) {
            $this->postService->deletePost($post);
        }
        if ($courseId) {
            return $this->redirectToRoute('admin_courses_detail', ['id' => $courseId]);
        }
        return $this->redirectToRoute('admin_post_list');
    }

    #[Route('/admin/post/{id}/move/{direction}', name: 'admin_post_move', methods: ['POST'])]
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
