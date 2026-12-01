<?php

namespace App\Controller\Public;

use App\Entity\Course;
use App\Repository\CourseRepository;
use App\Entity\PostCategory;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

class PublicCourseController extends AbstractController
{
    public function __construct(
        private readonly CourseRepository $courseRepository,
        private readonly TranslatorInterface $translator,
        private readonly PaginatorInterface $paginator,
    ) {
    }


    #[Route('/learn', name: 'public_learn_list_all', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listLearn(
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $page = 1,
    ): Response {
        return $this->renderLearnList($q, $page);
    }

    #[Route('/learn/category/{parentCategory}', name: 'public_learn_list_parent_category', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listLearnByCategory(
        string $parentCategory,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $page = 1,
    ): Response {
        return $this->renderLearnList($q, $page, $parentCategory, null);
    }

    #[Route('/learn/category/{parentCategory}/child/{childCategory}', name: 'public_learn_list_child_category', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function listLearnByChildCategory(
        string $parentCategory,
        string $childCategory,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter] int $page = 1,
    ): Response {
        return $this->renderLearnList($q, $page, $parentCategory, $childCategory);
    }

    private function renderLearnList(
        string $rawSearch,
        int $page,
        ?string $parentCategory = null,
        ?string $childCategory = null,
    ): Response {
        /** @var list<PostCategory> $childCategories */
        $childCategories = [];

        $search = trim($rawSearch);
        $query = $this->courseRepository->createPublishedFilterQueryBuilder(
            $parentCategory,
            $childCategory,
            $search,
        );

        $courses = $this->paginator->paginate(
            $query->getQuery(),
            max(1, $page),
            10,
        );
        $searchActionUrl = match (true) {
            $parentCategory !== null && $childCategory !== null => $this->generateUrl('public_learn_list_child_category', [
                'parentCategory' => $parentCategory,
                'childCategory' => $childCategory,
            ]),
            $parentCategory !== null => $this->generateUrl('public_learn_list_parent_category', [
                'parentCategory' => $parentCategory,
            ]),
            default => $this->generateUrl('public_learn_list_all'),
        };
        return $this->render('public/course/list.html.twig', [
            'metaTitle' => $this->translator->trans('public.course.metaTitle', [], 'messages') . ' - Zorstack',
            'metaDescription' => $this->translator->trans('public.course.metaDescription', [], 'messages'),
            'courses' => $courses,
            'parentCategory' => $parentCategory,
            'childCategory' => $childCategory,
            'search' => $search,
            'childCategories' => $childCategories,
            'searchActionUrl' => $searchActionUrl,
        ]);
    }

    #[Route('/course/{slug}', name: 'public_course_details', methods: ['GET'])]
    public function courseDetails(#[MapEntity(mapping: ['slug' => 'slug'])] Course $course): Response
    {
        if (!$course->isPublished()) {
            throw $this->createAccessDeniedException('This course is not available.');
        }
        $metaTitle = $course->getMetaTitle() . ' - Zorstack';
        $metaDescription = $course->getMetaDescription() . ' - Zorstack';
        return $this->render('public/course/details.html.twig', [
            'course' => $course,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
        ]);
    }
}
