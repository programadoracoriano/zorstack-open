<?php

namespace App\Controller\Admin;

use App\Repository\CourseRepository;
use App\Repository\PostRepository;
use App\Repository\UserProfileRepository;
use App\Security\Voter\AdminAuthVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    #[IsGranted(AdminAuthVoter::VIEW, message: 'admin.common.noPermissions')]
    public function index(
        UserProfileRepository $userRepository,
        PostRepository $postRepository,
        CourseRepository $courseRepository
    ): Response {
        $usersCount = $userRepository->count([]);
        $postsCount = $postRepository->count([]);
        $coursesCount = $courseRepository->count([]);

        return $this->render('admin/dashboard.html.twig', [
            'usersCount' => $usersCount,
            'postsCount' => $postsCount,
            'coursesCount' => $coursesCount,
        ]);
    }
}
