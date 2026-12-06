<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::RESPONSE)]
final readonly class NoIndexListener
{
    private const NOINDEX_PREFIXES = [
        '/admin',
        '/login',
        '/signup',
        '/reset-password',
        '/account',
        '/no-permission',
    ];

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();

        foreach (self::NOINDEX_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $event->getResponse()->headers->set('X-Robots-Tag', 'noindex, nofollow');
                return;
            }
        }
    }
}
