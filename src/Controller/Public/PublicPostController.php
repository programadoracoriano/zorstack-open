<?php

namespace App\Controller\Public;

use App\Entity\Post;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Routing\Attribute\Route;

class PublicPostController extends AbstractController
{
    #[Route('/articles', name: 'public_article_list', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listPosts(TranslatorInterface $translator): Response
    {
        return $this->render('public/post/list.html.twig', [
        'metaTitle' => $translator->trans('public.articles.metaTitle', [], 'messages') . ' - Zorstack',
        'metaDescription' => $translator->trans('public.articles.metaDescription', [], 'messages'),
    ]);
    }

    #[Route('/article/{slug}', name: 'public_article_details', methods: ['GET'])]
    public function postDetails(#[MapEntity(mapping: ['slug' => 'slug'])] Post $post): Response
    {
        $publishedAt = $post->getPublishedAt();
        if ($publishedAt === null || $publishedAt > new \DateTimeImmutable()) {
            throw $this->createNotFoundException('This article is not available.');
        }

        $course = $post->getCourse();
        $previous = null;
        $next = null;

        if ($course) {
            $lessons = $course->getPosts()
            ->filter(static fn (Post $p) => $p->getPublishedAt() !== null && $p->getPublishedAt() <= new \DateTimeImmutable())
            ->getValues();
            foreach ($lessons as $index => $lesson) {
                if ($lesson === $post) {
                    $previous = $lessons[$index - 1] ?? null;
                    $next = $lessons[$index + 1] ?? null;
                    break;
                }
            }
        }
        $metaTitle = $post->getMetaTitle() . ' - Zorstack';
        $metaDescription = $post->getMetaDescription() . ' - Zorstack';
        return $this->render('public/post/details.html.twig', [
            'post' => $post,
            'course' => $course,
            'previous' => $previous,
            'next' => $next,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'isAdmin' => false,
        ]);
    }
}
