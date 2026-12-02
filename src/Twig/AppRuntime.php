<?php

namespace App\Twig;

use App\Entity\PostCategory;
use App\Repository\PostCategoryRepository;

final readonly class AppRuntime
{
    public function __construct(
        private PostCategoryRepository $categoryRepository,
    ) {
    }
    /**
     * @return list<PostCategory>
     */
    public function getParentCategories(): array
    {
        return $this->categoryRepository->getParentCategories();
    }
}
