<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

abstract class ControllerUnitTestCase extends \PHPUnit\Framework\TestCase
{
    protected function setControllerServices(AbstractController $controller, array $services): void
    {
        $container = new ContainerBuilder();
        foreach ($services as $id => $service) {
            $container->set($id, $service);
        }

        $controller->setContainer($container);
    }

    protected function createTwig(string $content): Environment
    {
        $twig = $this->createMock(Environment::class);
        $twig->method('render')->willReturn($content);

        return $twig;
    }

    protected function createRouter(string $url = '/target'): UrlGeneratorInterface
    {
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn($url);

        return $router;
    }
}
