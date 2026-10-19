<?php

namespace App\Controller\Admin\Post;

use App\Repository\PostRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PostCategoryController extends AbstractController {
    #[Route('/posts/categories', name: 'app_post_categories_list', methods: ['GET'])]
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
}