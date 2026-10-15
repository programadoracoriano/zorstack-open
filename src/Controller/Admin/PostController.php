<?php

namespace App\Controller\Admin;

use App\Dto\Admin\PostInput;
use App\Form\Admin\PostType;
use App\Repository\PostRepository;
use App\Service\Admin\PostService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PostController extends AbstractController
{
    public function __construct(private readonly PostService $postService) {}

    #[Route('/posts', name: 'app_post_list', methods: ['GET'])]
    public function listPosts(Request $request, PostRepository $post): Response {
        $user = $this->getUser();
        // TODO: Create Voter to resolve this
        if (!$user) {
            throw $this->createAccessDeniedException('Tens de estar autenticado para criar um artigo.');
        }
        $posts = $post->findAll();
        return $this->render('admin/post/list.html.twig', [
            'posts' => $posts,
        ]);
    }

    #[Route('/posts/create', name: 'app_create_post', methods: ['POST', 'GET'])]
    public function createPost(PostInput $post, Request $request): Response
    {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Tens de estar autenticado para criar um artigo.');
        }
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
            $this->postService->createPost($post, $imageFile, $user);
            return $this->redirectToRoute('app_post_list');
        }
        return $this->render('admin/post/create.html.twig', [
            'controller_name' => 'PostController',
            'form' => $form->createView()
        ]);
    }



}
