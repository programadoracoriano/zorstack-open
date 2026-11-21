<?php

namespace App\Controller\Public;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsController]
final class RobotsController extends AbstractController
{
    #[Route('/robots.txt', name: 'app_robots', defaults: ['_format' => 'txt'], methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        // Block all crawlers on dev/staging environments
        if ($this->getParameter('kernel.environment') !== 'prod') {
            $lines = [
                'User-agent: *',
                'Disallow: /',
            ];
        } else {
            $sitemapUrl = $this->generateUrl(
                'PrestaSitemapBundle_index',
                ['_format' => 'xml'],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            $lines = [
                'User-agent: *',
                'Allow: /',
                '',
                '# Block private/internal paths',
                'Disallow: /admin',
                'Disallow: /login',
                'Disallow: /signup',
                'Disallow: /reset-password',
                'Disallow: /account',
                'Disallow: /no-permission',
                'Disallow: /_profiler',
                'Disallow: /_wdt',
                '',
                'Sitemap: ' . $sitemapUrl,
            ];
        }

        $response = new Response(implode("\n", $lines) . "\n", Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
        $response->setPublic();
        $response->setMaxAge(86400);

        return $response;
    }
}
