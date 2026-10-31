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
            ->with('admin/dashboard.html.twig', ['controller_name' => 'DashboardController']);

        $controller = new DashboardController();
        $this->setControllerServices($controller, ['twig' => $twig]);

        $response = $controller->index();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<h1>Dashboard</h1>', $response->getContent());
    }
}
