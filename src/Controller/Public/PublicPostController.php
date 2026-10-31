<?php

namespace App\Controller\Public;

use App\Entity\Post;
use App\Repository\PostRepository;
use App\Security\Voter\UserAuthVoter;
use App\Service\Admin\PostService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

class PublicPostController extends AbstractController
{
    public function __construct(private readonly PostService $postService, private readonly ObjectMapperInterface $objectMapper)
    {
    }



    #[Route('/articles', name: 'public_article_list', methods: ['GET'])]
    public function listPosts(Request $request, PostRepository $post, PaginatorInterface $paginator): Response
    {
        $query = $post->createQueryBuilder('p')
            ->orderBy('p.id', 'DESC')
            ->getQuery();
        $posts = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );
        return $this->render('public/post/list.html.twig', [
            'posts' => $posts,
        ]);
    }

    #[Route('/article/{slug}', name: 'public_article_details', methods: ['GET'])]
    public function postDetails(#[MapEntity(mapping: ['slug' => 'slug'])] Post $post): Response
    {
        return $this->render('public/post/details.html.twig', [
            'post' => $post,
        ]);
    }

}
