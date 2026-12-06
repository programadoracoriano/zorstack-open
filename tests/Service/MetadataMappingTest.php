<?php

namespace App\Tests\Service;

use App\Entity\Course;
use App\Service\Post\PostService;
use App\Tests\Helper\DtoFactoryTrait;
use App\Tests\Helper\TestFactoryTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class MetadataMappingTest extends KernelTestCase
{
    use TestFactoryTrait;
    use DtoFactoryTrait;
    private PostService $postService;
    protected function setUp(): void
    {
        self::bootKernel(['environment' => 'test']);
        $this->postService = self::getContainer()->get(PostService::class);
    }

    public function testPostMetadataLifeCycle(): void
    {

        $user = $this->createTestUser();
        $category = $this->createTestPostCategory();
        $input = $this->createPostInput([
            'category' => $category,
            'metaTitle' => 'SEO title',
            'metaDescription' => 'SEO description',
        ]);
        $image = $this->createTestUploadedImage();
        $post = $this->postService->createPost($input, $image, $user, null);
        self::assertSame('SEO title', $input->metaTitle);
        self::assertSame('SEO description', $input->metaDescription);

        $editInput = $this->createPostInput([
            'category' => $category,
            'metaTitle' => 'Updated title',
            'metaDescription' => null,
        ]);

        $this->postService->updatePost($post, $editInput, null, $user);

        self::assertSame('Updated title', $post->getMetaTitle());
        self::assertNull($post->getMetaDescription());
    }


    public function testCourseInputMapsToCourseEntity(): void
    {
        $input = $this->createCourseInput([
            'metaTitle' => 'Course title',
            'metaDescription' => null,
        ]);

        $course = $this->objectMapperHandle()->map($input, new Course());

        self::assertSame('Course title', $course->getMetaTitle());
        self::assertNull($course->getMetaDescription());
    }
}
