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
    #[Route('/', name: 'public_home')]
    public function index(
        MetaTagsManagerInterface $metaTags,
        TranslatorInterface $translator,
        PostRepository $postRepository,
        CourseRepository $courseRepository,
    ): Response {
        $metaTags->setTitle($translator->trans('common.metaTitle'));
        $metaTags->setDescription($translator->trans('common.metaDescription'));
        $metaTags->setKeywords(explode(',', $translator->trans('common.keywords')));

        // Get latest posts (limit 6)
        $latestPosts = $postRepository->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        // Get latest courses (limit 6)
        $latestCourses = $courseRepository->createQueryBuilder('c')
            ->where('c.published = true')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        return $this->render('public/home.html.twig', [
            'latestPosts' => $latestPosts,
            'latestCourses' => $latestCourses,
        ]);
    }
}
