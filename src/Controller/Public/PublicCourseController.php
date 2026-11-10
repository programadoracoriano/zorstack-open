<?php

namespace App\Controller\Public;

use App\Entity\Course;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicCourseController extends AbstractController
{
    #[Route('/learn', name: 'public_learn', methods: ['GET'])]
    public function learnPage(): Response
    {
        return $this->render('public/course/learn.html.twig');
    }

    #[Route('/course/{slug}', name: 'public_course_details', methods: ['GET'])]
    public function courseDetails(#[MapEntity(mapping: ['slug' => 'slug'])] Course $course): Response
    {
        if (!$course->isPublished()) {
            throw $this->createAccessDeniedException('This course is not available.');
        }

        return $this->render('public/course/details.html.twig', [
            'course' => $course,
        ]);
    }
}
