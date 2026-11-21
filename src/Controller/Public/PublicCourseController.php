<?php

namespace App\Controller\Public;

use App\Entity\Course;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicCourseController extends AbstractController
{
    #[Route('/learn', name: 'public_learn', methods: ['GET'], options: ['sitemap' => ['priority' => 1.0, 'changefreq' => 'daily']])]
    public function learnPage(TranslatorInterface $translator): Response
    {
        return $this->render('public/course/list.html.twig', [
            'metaTitle' => $translator->trans('public.course.metaTitle'),
            'metaDescription' => $translator->trans('public.course.metaDescription'),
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
