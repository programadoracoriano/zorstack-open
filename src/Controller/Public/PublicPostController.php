<?php

namespace App\Controller\Public;

use App\Entity\Post;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
        if (!$post->isPublished()) {
            throw $this->createNotFoundException('This article is not available.');
        }

        $course = $post->getCourse();
        $previous = null;
        $next = null;

        if ($course) {
            $lessons = $course->getPosts()->filter(static fn (Post $p) => $p->isPublished())->getValues();
            foreach ($lessons as $index => $lesson) {
                if ($lesson === $post) {
                    $previous = $lessons[$index - 1] ?? null;
                    $next = $lessons[$index + 1] ?? null;
                    break;
                }
            }
        }

        return $this->render('public/post/details.html.twig', [
            'post' => $post,
            'course' => $course,
            'previous' => $previous,
            'next' => $next,
        ]);
    }
}
