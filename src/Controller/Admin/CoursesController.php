<?php

namespace App\Controller\Admin;

use App\Dto\Course\CourseInput;
use App\Entity\Course;
use App\Form\Course\CourseType;
use App\Repository\CourseRepository;
use App\Security\Voter\AdminAuthVoter;
use App\Service\Course\CourseService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

final class CoursesController extends AbstractController
{
    public function __construct(
        private readonly CourseService $courseService,
        private readonly ObjectMapperInterface $objectMapper,
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('/admin/courses', name: 'admin_courses_list')]
    #[IsGranted(AdminAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function listCourses(CourseRepository $courseRepository, PaginatorInterface $paginator, Request $request): Response
    {
        $query = $courseRepository->createQueryBuilder('p')
            ->orderBy('p.id', 'DESC')
            ->getQuery();
        $courses = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );
        return $this->render('admin/course/list.html.twig', [
            'controller_name' => 'CoursesController',
            'courses' => $courses,
        ]);
    }

    #[Route('/admin/courses/create', name: 'admin_courses_create')]
    #[IsGranted(AdminAuthVoter::CREATE, message: 'admin.common.noPermissions')]
    public function createCourses(Request $request, CourseInput $courseInput): Response
    {
        $form = $this->createForm(CourseType::class, $courseInput);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->courseService->createCourse($courseInput);
            $this->addFlash('success', $this->translator->trans('feedback.messages.courseSuccessCreated', [], 'messages'));
            return $this->redirectToRoute('admin_courses_list');
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/course/create_edit.html.twig', [
            'controller_name' => 'CoursesController',
            'form' => $form,
            'isCreate' => true,
        ]);
    }

    #[Route('/admin/courses/{id}/edit', name: 'admin_courses_edit')]
    #[IsGranted(AdminAuthVoter::EDIT, message: 'admin.common.noPermissions')]
    public function editCourse(Request $request, CourseInput $courseInput, Course $course): Response
    {
        $mappedPost = $this->objectMapper->map($course, $courseInput);
        $form = $this->createForm(CourseType::class, $mappedPost);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->courseService->updateCourse($course, $mappedPost);
            $this->addFlash('success', $this->translator->trans('feedback.messages.courseSuccessUpdated', [], 'messages'));
            return $this->redirectToRoute('admin_courses_list');
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/course/create_edit.html.twig', [
            'controller_name' => 'CoursesController',
            'form' => $form,
            'course' => $course,
            'isCreate' => false,
        ], new Response(status:$status));
    }

    #[Route('/admin/course/{id}/details', name: 'admin_course_details', methods: ['POST', 'GET'])]
    #[IsGranted(AdminAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function postCourseDetails(Request $request, Course $course): Response
    {
        return $this->render('admin/course/detail.html.twig', [
            'controller_name' => 'CoursesController',
            'course' => $course,
        ]);
    }

    #[Route('/admin/courses/{id}/delete', name: 'admin_courses_delete')]
    #[IsGranted(AdminAuthVoter::DELETE, message: 'admin.common.noPermissions')]
    public function deleteCourse(Request $request, Course $course): Response
    {
        $token = $request->request->get('_token');
        if ($this->isCsrfTokenValid('delete' . $course->getId(), (string) $token)) {
            try {
                $this->courseService->deleteCourse($course);
                $this->addFlash('success', $this->translator->trans('feedback.messages.courseSuccessDeleted'));
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        return $this->redirectToRoute('admin_courses_list');
    }
}
