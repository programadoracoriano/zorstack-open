<?php

namespace App\Controller\Public;

use App\Entity\Post;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

class PublicPostController extends AbstractController
{
    #[Route('/articles', name: 'public_article_list', methods: ['GET'])]
    public function listPosts(): Response
    {
        return $this->render('public/post/list.html.twig');
    }

    #[Route('/article/{slug}', name: 'public_article_details', methods: ['GET'])]
    public function postDetails(#[MapEntity(mapping: ['slug' => 'slug'])] Post $post): Response
    {
        return $this->render('public/post/details.html.twig', [
            'post' => $post,
        ]);
    }
}
