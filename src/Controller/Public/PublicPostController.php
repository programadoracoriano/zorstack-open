<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Entity\Post;
use App\Entity\PostCategory;
use App\Repository\PostRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

class PublicPostController extends AbstractController
{
    public function __construct(
        private readonly PostRepository $postRepository,
        private readonly PaginatorInterface $paginator,
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('/articles', name: 'public_article_list_all', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listPosts(
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $page = 1,
    ): Response {
        return $this->renderArticleList($q, $page);
    }

    #[Route('/articles/category/{parentCategory}', name: 'public_article_list_parent_category', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listPostsByCategory(
        string $parentCategory,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $page = 1,
    ): Response {
        return $this->renderArticleList($q, $page, $parentCategory, null);
    }

    #[Route('/articles/category/{parentCategory}/child/{childCategory}', name: 'public_article_list_child_category', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listPostsByChildCategory(
        string $parentCategory,
        string $childCategory,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $page = 1,
    ): Response {
        return $this->renderArticleList($q, $page, $parentCategory, $childCategory);
    }

    private function renderArticleList(
        string $rawSearch,
        int $page,
        ?string $parentCategory = null,
        ?string $childCategory = null,
    ): Response {
        /** @var list<PostCategory> $childCategories */
        $childCategories = [];

        $search = trim($rawSearch);
        $query = $this->postRepository->createPublishedFilterQueryBuilder(
            $parentCategory,
            $childCategory,
            $search,
        );

        $posts = $this->paginator->paginate(
            $query->getQuery(),
            max(1, $page),
            10,
        );
        $searchActionUrl = match (true) {
            $parentCategory !== null && $childCategory !== null => $this->generateUrl('public_article_list_child_category', [
                'parentCategory' => $parentCategory,
                'childCategory' => $childCategory,
            ]),
            $parentCategory !== null => $this->generateUrl('public_article_list_parent_category', [
                'parentCategory' => $parentCategory,
            ]),
            default => $this->generateUrl('public_article_list_all'),
        };
        return $this->render('public/post/list.html.twig', [
            'metaTitle' => $this->translator->trans('public.articles.metaTitle', [], 'messages') . ' - Zorstack',
            'metaDescription' => $this->translator->trans('public.articles.metaDescription', [], 'messages') . ' - Zorstack',
            'posts' => $posts,
            'parentCategory' => $parentCategory,
            'childCategory' => $childCategory,
            'search' => $search,
            'childCategories' => $childCategories,
            'searchActionUrl' => $searchActionUrl,
        ]);
    }

    #[Route('/article/{slug}', name: 'public_article_details', methods: ['GET'])]
    public function postDetails(#[MapEntity(expr: 'repository.findPublishedBySlugWithCategory(slug)')] Post $post): Response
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
