<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class UserTwoFactorSubscriber
{
    public const SESSION_KEY = '2fa_verified';
    public const TARGET_PATH_KEY = '2fa_target_path';

    public function __construct(
        private RequestStack $requestStack,
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * Intercept requests to enforce 2FA verification (when enabled)
     * and mandatory 2FA setup for administrators.
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 0)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if ($this->isExemptRequest($request)) {
            return;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User) {
            return;
        }

        $hasTotpConfigured = $user->isTotpEnabled() && null !== $user->getTotpSecret() && '' !== $user->getTotpSecret();
        $rawRoute = $request->attributes->get('_route');
        $route = \is_string($rawRoute) ? $rawRoute : '';
        $path = $request->getPathInfo();

        // 1. User has 2FA enabled -> must verify 2FA code for this session
        if ($hasTotpConfigured) {
            $session = $this->getSession($request);
            if ($session && true === $session->get(self::SESSION_KEY)) {
                return;
            }

            if ('user_2fa' === $route || '/panel/2fa' === $path) {
                return;
            }

            if ($session && $request->isMethod('GET')) {
                $session->set(self::TARGET_PATH_KEY, $request->getUri());
            }

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('user_2fa')));

            return;
        }

        // 2. User does NOT have 2FA enabled -> mandatory for admins, optional for normal users
        if ($user->isAdmin()) {
            if (\in_array($route, ['user_settings_2fa_setup', 'user_settings_2fa_setup_cancel'], true)
                || str_starts_with($path, '/user/settings/2fa/setup')
            ) {
                return;
            }

            $session = $this->getSession($request);
            if ($session && $request->isMethod('GET')) {
                $session->set(self::TARGET_PATH_KEY, $request->getUri());
            }

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('user_settings_2fa_setup')));
        }
    }

    /**
     * Reset 2FA verification on new login.
     */
    #[AsEventListener(event: LoginSuccessEvent::class)]
    public function onUserLogin(LoginSuccessEvent $event): void
    {
        $user = $event->getAuthenticatedToken()->getUser();
        if (!$user instanceof User) {
            return;
        }

        $session = $this->getSession($event->getRequest());
        if ($session) {
            $session->remove(self::SESSION_KEY);
        }
    }

    private function isExemptRequest(Request $request): bool
    {
        $path = $request->getPathInfo();
        $rawRoute = $request->attributes->get('_route');
        $route = \is_string($rawRoute) ? $rawRoute : '';

        if ('app_logout' === $route || '/logout' === $path || '/settings/logout' === $path) {
            return true;
        }

        return str_starts_with($path, '/_profiler')
            || str_starts_with($path, '/_wdt')
            || str_starts_with($path, '/assets')
            || str_starts_with($path, '/build');
    }

    private function getAuthenticatedUser(): ?User
    {
        $token = $this->tokenStorage->getToken();
        if (!$token instanceof TokenInterface) {
            return null;
        }

        $user = $token->getUser();

        return $user instanceof User ? $user : null;
    }

    private function getSession(Request $request): ?SessionInterface
    {
        if ($request->hasSession()) {
            return $request->getSession();
        }

        try {
            return $this->requestStack->getSession();
        } catch (\Throwable) {
            return null;
        }
    }
}
