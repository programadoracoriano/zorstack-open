<?php

namespace App\Tests\Helper;

use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * @method static ContainerInterface getContainer()
 */
trait WebHelperTrait
{
    protected function loginTestUser(UserInterface $user, string $firewall = 'main'): void
    {
        $token = new UsernamePasswordToken($user, $firewall, $user->getRoles());
        self::getContainer()->get(TokenStorageInterface::class)->setToken($token);
    }

    protected function urlGenerator(string $route, ?array $parameters = []): string
    {
        return self::getContainer()->get(UrlGeneratorInterface::class)->generate($route, $parameters);
    }

    protected function environmentHtml(string $template, ?array $parameters = []): string
    {
        return self::getContainer()->get(Environment::class)->render($template, $parameters ?? []);
    }

    protected function pushSimulatedRequest(Request $request): void
    {
        self::getContainer()->get(RequestStack::class)->push($request);
    }

    protected function pushSimulatedRoute(string $route, array $parameters = []): Request
    {
        $url = $this->urlGenerator($route, $parameters);
        $request = Request::create($url);
        $request->attributes->set('_route', $route);
        $request->attributes->set('_route_params', $parameters);
        $request->setSession(new Session(new MockArraySessionStorage()));

        $this->pushSimulatedRequest($request);

        return $request;
    }

    protected function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        return self::getContainer()->get(TranslatorInterface::class)->trans($id, $parameters, $domain, $locale);
    }

    protected function passwordHasher(UserInterface $user, string $password): string
    {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        return $hasher->hashPassword($user, $password);
    }
}
