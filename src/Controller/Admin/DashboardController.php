<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Security\Voter\UserAuthVoter;
use App\Repository\UserProfileRepository;
use App\Repository\PostRepository;
use App\Repository\CourseRepository;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    #[IsGranted(UserAuthVoter::VIEW, message: 'admin.common.noPermissions')]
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
