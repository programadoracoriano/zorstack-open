<?php

namespace App\EventListener;

use App\Repository\PostRepository;
use App\Repository\CourseRepository;
use Presta\SitemapBundle\Event\SitemapPopulateEvent;
use Presta\SitemapBundle\Sitemap\Url\UrlConcrete;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener(event: SitemapPopulateEvent::class)]
final readonly class SiteMapListener
{
    public function __construct(
        private PostRepository $postRepository,
        private CourseRepository $courseRepository,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(SitemapPopulateEvent $event): void
    {
        $section = $event->getSection();

        if ($section === null || $section === 'articles') {
            $this->populateArticles($event);
        }

        if ($section === null || $section === 'courses') {
            $this->populateCourses($event);
        }
    }

    private function populateArticles(SitemapPopulateEvent $event): void
    {
        $urls = $event->getUrlContainer();
        /** @var iterable<array{slug: string, updatedAt: \DateTimeInterface|null}> $rows */
        $rows = $this->postRepository->createQueryBuilder('a')
            ->select('a.slug', 'a.updatedAt')
            ->where('a.published = :published')
            ->setParameter('published', true)
            ->getQuery()
            ->toIterable();

        foreach ($rows as $row) {
            $urls->addUrl(
                new UrlConcrete(
                    $this->urlGenerator->generate('public_article_details', ['slug' => $row['slug']], UrlGeneratorInterface::ABSOLUTE_URL),
                    $row['updatedAt'],
                    UrlConcrete::CHANGEFREQ_WEEKLY,
                    0.8
                ),
                'articles'
            );
        }
    }

    private function populateCourses(SitemapPopulateEvent $event): void
    {
        $urls = $event->getUrlContainer();
        /** @var iterable<array{slug: string, updatedAt: \DateTimeInterface|null}> $rows */
        $rows = $this->courseRepository->createQueryBuilder('c')
            ->select('c.slug', 'c.updatedAt')
            ->where('c.published = :published')
            ->setParameter('published', true)
            ->getQuery()
            ->toIterable();

        foreach ($rows as $row) {
            $urls->addUrl(
                new UrlConcrete(
                    $this->urlGenerator->generate('public_course_details', ['slug' => $row['slug']], UrlGeneratorInterface::ABSOLUTE_URL),
                    $row['updatedAt'],
                    UrlConcrete::CHANGEFREQ_MONTHLY,
                    0.9
                ),
                'courses'
            );
        }
    }
}
