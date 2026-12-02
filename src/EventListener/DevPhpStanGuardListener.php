<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Process\Process;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[When(env: 'dev')]
#[AsEventListener(event: KernelEvents::REQUEST, priority: 100)]
final class DevPhpStanGuardListener
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if (str_starts_with($path, '/_wdt') || str_starts_with($path, '/_profiler')) {
            return;
        }

        $process = new Process([
            $this->projectDir . '/vendor/bin/phpstan',
            'analyse',
            '--no-progress',
            '--error-format=raw',
        ], $this->projectDir);

        $process->run();

        if (!$process->isSuccessful()) {
            $output = trim($process->getOutput() . "\n" . $process->getErrorOutput());

            throw new \RuntimeException(
                "PHPStan failed! Fix the type errors before continuing:\n\n" . $output
            );
        }
    }
}
