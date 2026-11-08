<?php

namespace App\Controller\Public;

use App\Entity\Course;
use App\Entity\PostCategory;
use App\Enum\CourseLevelEnum;
use App\Repository\CourseRepository;
use App\Repository\PostCategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicCourseController extends AbstractController
{
    #[Route('/learn', name: 'public_learn', methods: ['GET'])]
    public function learnPage(
        CourseRepository $courseRepository,
        PostCategoryRepository $categoryRepository,
        Request $request
    ): Response {
        // Get all published courses
        $query = $courseRepository->createQueryBuilder('c')
            ->where('c.published = true')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery();

        $courses = $query->getResult();

        // Get all categories for filter
        $categories = $categoryRepository->findAll();
        $levels = CourseLevelEnum::cases();

        return $this->render('public/course/learn.html.twig', [
            'courses' => $courses,
            'categories' => $categories,
            'levels' => $levels,
        ]);
    }

    #[Route('/course/{slug}', name: 'public_course_details', methods: ['GET'])]
    public function courseDetails(Course $course): Response
    {
        if (!$course->isPublished()) {
            throw $this->createAccessDeniedException('This course is not available.');
        }

        return $this->render('public/course/details.html.twig', [
            'course' => $course,
        ]);
    }
}
