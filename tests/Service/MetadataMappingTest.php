<?php

namespace App\Tests\Service;

use App\Dto\Admin\Post\PostInput;
use App\Entity\Course;
use App\Entity\Post;
use App\Entity\User;
use App\Service\Admin\PostService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class MetadataMappingTest extends KernelTestCase
{
    public function testPostMetadataIsMappedOnCreateUpdateAndEdit(): void
    {
        self::bootKernel();
        $mapper = self::getContainer()->get(ObjectMapperInterface::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(Post::class));
        $entityManager->expects(self::exactly(2))->method('flush');
        $service = new PostService($entityManager, $mapper);
        $input = new PostInput();
        $input->metaTitle = 'SEO title';
        $input->metaDescription = 'SEO description';
        $user = new User();

        $post = $service->createPost($input, null, $user);
        self::assertSame('SEO title', $post->getMetaTitle());
        self::assertSame('SEO description', $post->getMetaDescription());

        $editInput = $mapper->map($post, PostInput::class);
        self::assertSame('SEO title', $editInput->metaTitle);
        self::assertSame('SEO description', $editInput->metaDescription);
        $editInput->metaTitle = 'Updated title';
        $editInput->metaDescription = null;
        $service->updatePost($post, $editInput, null, $user);
        self::assertSame('Updated title', $post->getMetaTitle());
        self::assertNull($post->getMetaDescription());

        $metadata = self::getContainer()->get('doctrine')->getManager()->getClassMetadata(Post::class);
        self::assertSame('meta_title', $metadata->getColumnName('metaTitle'));
        self::assertSame('meta_description', $metadata->getColumnName('metaDescription'));
    }

    public function testCourseMetadataIsMappedInBothDirections(): void
    {
        self::bootKernel();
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
