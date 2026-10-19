<?php

namespace App\Service\Admin;

use App\Dto\Admin\Post\PostInput;
use App\Entity\Post;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class PostCategoryService {
    public function __construct(private readonly EntityManagerInterface $entityManager, private readonly ObjectMapperInterface $mapper) {}

    public function createPostCategory(PostInput $postInput, ?UploadedFile $imageFile,  User $user): Post {
        $post = $this->mapper->map($postInput, Post::class);
        $post->setAuthor($user);
        if ($imageFile) {
            $post->setImageFile($imageFile);
        }
        $this->entityManager->persist($post);
        $this->entityManager->flush();
        return $post;
    }
}