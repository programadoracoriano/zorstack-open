<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\Security\TotpService;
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
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class UserTwoFactorSubscriber
{
    public const SESSION_KEY = '2fa_verified';
    public const TARGET_PATH_KEY = '2fa_target_path';
    public const LOGIN_TOTP_FIELD = '_totp_code';

    public function __construct(
        #[Autowire(env: 'bool:ADMIN_TOTP_MANDATORY')]
        private bool $adminTotpMandatory,
        private RequestStack $requestStack,
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        private TotpService $totpService,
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

            if ('user_2fa' === $route || '/user/2fa' === $path) {
                return;
            }

            if ($session && $request->isMethod('GET')) {
                $session->set(self::TARGET_PATH_KEY, $request->getUri());
            }

            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('user_2fa')));

            return;
        }

        // 2. User does NOT have 2FA enabled -> mandatory for admins, optional for normal users
        if ($this->adminTotpMandatory && $user->isAdmin()) {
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
     * Validate optional 2FA code directly on the login form when 2FA is enabled for the user.
     */
    #[AsEventListener(event: CheckPassportEvent::class, priority: -10)]
    public function onCheckPassport(CheckPassportEvent $event): void
    {
        if (!$event->getAuthenticator() instanceof AbstractLoginFormAuthenticator) {
            return;
        }

        $user = $event->getPassport()->getUser();
        if (!$user instanceof User) {
            return;
        }

        $hasTotpConfigured = $user->isTotpEnabled() && null !== $user->getTotpSecret() && '' !== $user->getTotpSecret();
        if (!$hasTotpConfigured) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        if (!$request instanceof Request) {
            return;
        }

        $rawCode = $request->request->get(self::LOGIN_TOTP_FIELD, '');
        $code = \is_string($rawCode) ? trim($rawCode) : '';

        if ('' === $code) {
            throw new CustomUserMessageAuthenticationException('Two-factor authentication code is required.');
        }

        if (!$this->totpService->verifyCode((string) $user->getTotpSecret(), $code)) {
            throw new CustomUserMessageAuthenticationException('Invalid two-factor authentication code.');
        }
    }

    /**
     * Mark 2FA verification on new login if user authenticated with their 2FA code.
     */
    #[AsEventListener(event: LoginSuccessEvent::class)]
    public function onUserLogin(LoginSuccessEvent $event): void
    {
        $user = $event->getAuthenticatedToken()->getUser();
        if (!$user instanceof User) {
            return;
        }

        $session = $this->getSession($event->getRequest());
        if (!$session) {
            return;
        }

        $hasTotpConfigured = $user->isTotpEnabled() && null !== $user->getTotpSecret() && '' !== $user->getTotpSecret();
        if ($hasTotpConfigured && $event->getAuthenticator() instanceof AbstractLoginFormAuthenticator) {
            $session->set(self::SESSION_KEY, true);

            return;
        }

        $session->remove(self::SESSION_KEY);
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
