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
        $result = preg_replace_callback('/<img\s+([^>]*?)src=["\']([^"\']+)["\']([^>]*?)>/i', function ($matches) use ($filterName): string {
            $beforeSrc = $matches[1];
            $originalUrl = $matches[2];
            $afterSrc = $matches[3];

            if (str_contains($originalUrl, 'images/posts/') || str_contains($originalUrl, '/uploads/')) {
                $cleanRes = preg_replace('/^(\.\.\/)+/', '', $originalUrl);
                $cleanPath = is_string($cleanRes) ? $cleanRes : $originalUrl;

                $parsedUrl = parse_url($cleanPath, PHP_URL_PATH);
                $pathForLiip = ltrim(is_string($parsedUrl) ? $parsedUrl : $cleanPath, '/');

                $filteredUrl = $this->filterService->getUrlOfFilteredImage($pathForLiip, $filterName);

                $combinedAttributes = trim($beforeSrc . ' ' . $afterSrc);
                $cleanedRes = preg_replace('/\b(width|height)=("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $combinedAttributes);
                $cleanedAttributes = is_string($cleanedRes) ? $cleanedRes : $combinedAttributes;

                $spaceRes = preg_replace('/\s+/', ' ', $cleanedAttributes);
                $normalizedAttributes = trim(is_string($spaceRes) ? $spaceRes : $cleanedAttributes);

                $space = !empty($normalizedAttributes) ? ' ' : '';

                return sprintf(
                    '<img%s style="max-width: 100%%; height: auto;" src="%s" loading="lazy">',
                    $space . $normalizedAttributes,
                    $filteredUrl
                );
            }

            return $matches[0];
        }, $htmlContent);

        return is_string($result) ? $result : $htmlContent;
    }
}
