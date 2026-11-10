<?php

namespace App\Tests\Service;

use App\Dto\Post\PostInput;
use App\Entity\Course;
use App\Entity\Post;
use App\Entity\User;
use App\Service\Post\PostService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class MetadataMappingTest extends KernelTestCase
{
    private PostService $postService;
    protected function setUp(): void
    {
        self::bootKernel(['environment' => 'test']);
        $this->postService = self::getContainer()->get(PostService::class);
    }

    public function testPostMetadataLifeCycle(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $user = new User();
        $user->setEmail('test@example.com');
        $user->setPassword('password');
        $entityManager->persist($user);
        $entityManager->flush();
        $input = new PostInput();
        $input->metaTitle = 'SEO title';
        $input->metaDescription = 'SEO description';
        $post = $this->postService->createPost($input, null, $user, null);
        self::assertSame('SEO title', $input->metaTitle);
        self::assertSame('SEO description', $input->metaDescription);

        $editInput = new PostInput();
        $editInput->metaTitle = 'Updated title';
        $editInput->metaDescription = null;

        $this->postService->updatePost($post, $editInput, null, $user);

        self::assertSame('Updated title', $post->getMetaTitle());
        self::assertNull($post->getMetaDescription());
    }

    public function testCourseMetadataIsMappedInBothDirections(): void
    {
        self::bootKernel(['environment' => 'test']);
        $mapper = self::getContainer()->get(ObjectMapperInterface::class);
        $input = new class () {
            public ?string $metaTitle = null;
            public ?string $metaDescription = null;
        };
        $input->metaTitle = 'Course title';
        $input->metaDescription = 'Course description';

        $course = $mapper->map($input, new Course());
        self::assertSame('Course title', $course->getMetaTitle());
        self::assertSame('Course description', $course->getMetaDescription());

        $course->setMetaTitle(null);
        $course->setMetaDescription('Updated description');
        $mapper->map($course, $input);
        self::assertNull($input->metaTitle);
        self::assertSame('Updated description', $input->metaDescription);

        $metadata = self::getContainer()->get('doctrine')->getManager()->getClassMetadata(Course::class);
        self::assertSame('meta_title', $metadata->getColumnName('metaTitle'));
        self::assertSame('meta_description', $metadata->getColumnName('metaDescription'));
    }
}
