<?php

namespace App\Twig;

use Liip\ImagineBundle\Service\FilterService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class HtmlFilter extends AbstractExtension
{
    public function __construct(
        private readonly FilterService $filterService
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('HtmlFilter', [$this, 'applyLiipToHtml'], ['is_safe' => ['html']]),
        ];
    }

    public function applyLiipToHtml(string $htmlContent, string $filterName = 'gallery_thumb'): string
    {
        return preg_replace_callback('/<img\s+([^>]*?)src=["\']([^"\']+)["\']([^>]*?)>/i', function ($matches) use ($filterName) {
            $beforeSrc = $matches[1];
            $originalUrl = $matches[2];
            $afterSrc = $matches[3];

            if (str_contains($originalUrl, 'images/posts/') || str_contains($originalUrl, '/uploads/')) {
                $cleanPath = preg_replace('/^(\.\.\/)+/', '', $originalUrl);
                $pathForLiip = ltrim(parse_url($cleanPath, PHP_URL_PATH), '/');


                $filteredUrl = $this->filterService->getUrlOfFilteredImage($pathForLiip, $filterName);


                $combinedAttributes = trim($beforeSrc . ' ' . $afterSrc);

                $combinedAttributes = preg_replace('/\b(width|height)=("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $combinedAttributes);
                $combinedAttributes = trim(preg_replace('/\s+/', ' ', $combinedAttributes));

                $space = !empty($combinedAttributes) ? ' ' : '';

                return sprintf(
                    '<img%s style="max-width: 100%%; height: auto;" src="%s" loading="lazy">',
                    $space . $combinedAttributes,
                    $filteredUrl
                );
            }

            return $matches[0];
        }, $htmlContent);
    }
}