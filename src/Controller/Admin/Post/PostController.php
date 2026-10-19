<?php

namespace App\Controller\Admin\Post;

use App\Dto\Admin\Post\PostInput;
use App\Form\Admin\PostType;
use App\Repository\PostRepository;
use App\Service\Admin\PostService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PostController extends AbstractController
{
    public function __construct(private readonly PostService $postService) {}

    #[Route('/posts', name: 'admin_post_list', methods: ['GET'])]
    public function listPosts(Request $request, PostRepository $post, PaginatorInterface $paginator): Response {
        $user = $this->getUser();
        // TODO: Create Voter to resolve this
        if (!$user) {
            throw $this->createAccessDeniedException('Tens de estar autenticado para criar um artigo.');
        }
        $query = $post->createQueryBuilder('p')
            ->orderBy('p.id', 'DESC')
            ->getQuery();
        $posts = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            1
        );
        return $this->render('admin/post/list.html.twig', [
            'posts' => $posts,
        ]);
    }

    #[Route('/posts/create', name: 'admin_create_post', methods: ['POST', 'GET'])]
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
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $imageFile */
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
