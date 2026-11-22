<?php

namespace App\Service\Post;

use App\Dto\Post\PostInput;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\CourseRepository;
use App\Repository\PostRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class PostService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ObjectMapperInterface $mapper,
        private readonly CourseRepository $courseRepository,
        private readonly PostRepository $postRepository,
    ) {
    }

    public function createPost(PostInput $postInput, ?UploadedFile $imageFile, User $user, ?string $courseId): Post
    {

        $post = $this->mapper->map($postInput, Post::class);
        $post->setAuthor($user);
        if ($postInput->now) {
            $post->setPublishedAt(new \DateTimeImmutable());
        }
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
        if ($input->now) {
            $post->setPublishedAt(new \DateTimeImmutable());
        }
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

    public function movePost(Post $post, string $direction): void
    {
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new \InvalidArgumentException('Invalid post move direction.');
        }

        $course = $post->getCourse();
        if (null === $course) {
            throw new \InvalidArgumentException('Cannot move a post without a course.');
        }

        $postId = $post->getId();
        if (null === $postId) {
            throw new \InvalidArgumentException('Cannot move a post without an ID.');
        }

        $this->entityManager->wrapInTransaction(function () use ($course, $postId, $direction): void {
            $this->entityManager->lock($course, LockMode::PESSIMISTIC_WRITE);
            $posts = $this->postRepository->findBy(
                ['course' => $course],
                ['position' => 'ASC', 'id' => 'ASC']
            );
            $index = null;
            foreach ($posts as $i => $item) {
                if ($item->getId() && $item->getId()->equals($postId)) {
                    $index = $i;
                    break;
                }
            }

            if (null === $index) {
                throw new \LogicException('Post not found in its course.');
            }

            $neighbor = $index + ('up' === $direction ? -1 : 1);
            if (isset($posts[$neighbor])) {
                [$posts[$index], $posts[$neighbor]] = [$posts[$neighbor], $posts[$index]];
            }

            foreach ($posts as $position => $item) {
                $item->setPosition($position);
            }
        });
    }
}
