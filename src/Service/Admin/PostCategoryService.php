<?php

namespace App\Service\Admin;

use App\Dto\Admin\Post\PostCategoryInput;
use App\Entity\PostCategory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class PostCategoryService {
    public function __construct(private readonly EntityManagerInterface $entityManager, private readonly ObjectMapperInterface $mapper) {}

    public function createPostCategory(PostCategoryInput $postCategoryInput): PostCategory {
        $postCategory = $this->mapper->map($postCategoryInput, PostCategory::class);
        $postCategory->setCreatedAt(new \DateTimeImmutable());
        $postCategory->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->persist($postCategory);
        $this->entityManager->flush();
        return $postCategory;
    }
}