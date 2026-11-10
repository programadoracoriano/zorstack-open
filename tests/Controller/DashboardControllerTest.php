<?php

namespace App\Tests\Controller;

use App\Controller\Admin\DashboardController;

class DashboardControllerTest extends ControllerUnitTestCase
{
    public function testIndexRendersDashboard(): void
    {
        $twig = $this->createTwig('<h1>Dashboard</h1>');
        $twig->expects(self::once())
            ->method('render')
            ->with('admin/dashboard.html.twig', ['usersCount' => 0, 'postsCount' => 0, 'coursesCount' => 0]);

        $controller = new DashboardController();
        $this->setControllerServices($controller, ['twig' => $twig]);

        $response = $controller->index($this->createStub(\App\Repository\UserProfileRepository::class), $this->createStub(\App\Repository\PostRepository::class), $this->createStub(\App\Repository\CourseRepository::class));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<h1>Dashboard</h1>', $response->getContent());
    }
}
