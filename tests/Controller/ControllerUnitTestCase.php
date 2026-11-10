<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

abstract class ControllerUnitTestCase extends \PHPUnit\Framework\TestCase
{
    protected function setControllerServices(AbstractController $controller, array $services): void
    {
        $container = new ContainerBuilder();
        if (!isset($services['request_stack'])) {
            $request = new Request();
            $request->setSession(new Session(new MockArraySessionStorage()));
            $requestStack = new RequestStack();
            $requestStack->push($request);
            $services['request_stack'] = $requestStack;
        }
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
