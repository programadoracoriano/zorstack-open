<?php

namespace App\Controller\Public;

use App\Repository\CourseRepository;
use App\Repository\PostRepository;
use Rami\SeoBundle\Metas\MetaTagsManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class PublicHomeController extends AbstractController
{
    #[Route('/', name: 'public_home', options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function index(
        MetaTagsManagerInterface $metaTags,
        TranslatorInterface $translator,
        PostRepository $postRepository,
        CourseRepository $courseRepository,
    ): Response {
        $latestPosts = $postRepository->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        $latestCourses = $courseRepository->createQueryBuilder('c')
            ->where('c.published = true')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();
        $metaTitle = $translator->trans('public.home.metaTitle');
        $metaDescription = $translator->trans('public.home.metaDescription');
        return $this->render('public/home.html.twig', [
            'latestPosts' => $latestPosts,
            'latestCourses' => $latestCourses,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
        ]);
    }
}
