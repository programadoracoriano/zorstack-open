<?php

namespace App\Service\Admin;

use App\Dto\Admin\Post\PostInput;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class PostService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ObjectMapperInterface $mapper,
        private readonly CourseRepository $courseRepository,
    ) {
    }

    public function createPost(PostInput $postInput, ?UploadedFile $imageFile, User $user, ?string $courseId): Post
    {

        $post = $this->mapper->map($postInput, Post::class);
        $post->setAuthor($user);
        if ($imageFile) {
            $post->setImageFile($imageFile);
        }
        if ($courseId) {
            $course = $this->courseRepository->find($courseId);
            if (!$course) {
                throw new \Exception('Course not found');
            }
            $course->addPost($post);
        }
        $this->entityManager->persist($post);
        $this->entityManager->flush();

        return $post;
    }

    public function updatePost(Post $post, PostInput $input, ?UploadedFile $imageFile, User $user): Post
    {
        $this->mapper->map($input, $post);
        $post->setAuthor($user);
        if ($imageFile) {
            $post->setImageFile($imageFile);
        }
        $this->entityManager->flush();
        return $post;
    }

    public function deletePost(Post $post): void
    {
        $this->entityManager->remove($post);
        $this->entityManager->flush();
    }
}
