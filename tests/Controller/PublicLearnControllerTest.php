<?php

namespace App\Tests\Controller;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PublicLearnControllerTest extends WebTestCase
{
    use WebHelperTrait;
    use TestFactoryTrait;

    protected KernelBrowser $client;
    protected string $url;
    public function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->url = '/learn';
    }

    public function testLearnListAllWithoutPostsPage(): void
    {
        $expectedText = $this->trans('public.learn.noCourses');
        $response = $this->client->request('GET', $this->url);
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($expectedText, $html);
    }

    public function testLearnListWithCategoryWithoutPostsPage(): void
    {
        $expectedText = $this->trans('public.learn.noCourses');
        $category = $this->createTestPostCategory();
        $response = $this->client->request('GET', $this->url . '/category/' . $category->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($expectedText, $html);
    }

    public function testLearnListWithChildCategoryWithoutPostsPage(): void
    {
        $parentCategory = $this->createTestPostCategory();
        $childCategory = $this->createTestPostCategory(parent: $parentCategory);
        $response = $this->client->request('GET', $this->url . '/category/' . $parentCategory->getSlug() . '/child/' . $childCategory->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($this->trans('public.learn.noCourses'), $html);
    }

    public function testLearnListWithPostsPage(): void
    {
        $post = $this->createTestCourse();
        $response = $this->client->request('GET', $this->url);
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($post->getTitle(), $html);
    }

    public function testLearnListWithCategoryWithPostsPage(): void
    {
        $category = $this->createTestPostCategory();
        $post = $this->createTestCourse(category: $category);
        $response = $this->client->request('GET', $this->url . '/category/' . $category->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($post->getTitle(), $html);
    }

    public function testLearnListWithChildCategoryWithPostsPage(): void
    {
        $parentCategory = $this->createTestPostCategory();
        $childCategory = $this->createTestPostCategory(parent: $parentCategory);
        $post = $this->createTestCourse(category: $childCategory);
        $response = $this->client->request('GET', $this->url . '/category/' . $parentCategory->getSlug() . '/child/' . $childCategory->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($post->getTitle(), $html);
    }

    public function testLearnListWithPaginationPage(): void
    {
        $courses = [];
        for ($i = 0; $i < 15; $i++) {
            $courses[] = $this->createTestCourse(flush: false);
        }
        $this->getEntityManager()->flush();
        $response = $this->client->request('GET', $this->url . '?page=2');
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($courses[14]->getTitle(), $html);
    }

    public function testLearnListWithCategoryWithPaginationPage(): void
    {
        $category = $this->createTestPostCategory();
        $courses = [];
        for ($i = 0; $i < 15; $i++) {
            $courses[] = $this->createTestCourse(category: $category, flush: false);
        }
        $this->getEntityManager()->flush();
        $response = $this->client->request('GET', $this->url . '/category/' . $category->getSlug() . '?page=2');
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($courses[14]->getTitle(), $html);
    }

    public function testLearnListWithChildCategoryWithPaginationPage(): void
    {
        $course = $this->createTestCourse();
        $parentCategory = $this->createTestPostCategory();
        $childCategory = $this->createTestPostCategory(parent: $parentCategory);
        $courses = [];
        for ($i = 0; $i < 15; $i++) {
            $courses[] = $this->createTestCourse(category: $childCategory, flush: false);
        }
        $this->getEntityManager()->flush();
        $response = $this->client->request('GET', $this->url . '/category/' . $parentCategory->getSlug() . '/child/' . $childCategory->getSlug() . '?page=2');
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($courses[14]->getTitle(), $html);
    }

    public function testCourseDetailPage(): void
    {
        $course = $this->createTestCourse();
        $response = $this->client->request('GET', $this->url . '/' . $course->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($course->getTitle(), $html);
    }

    public function testCourseDetailPageWithPosts(): void
    {
        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course, published: new \DateTimeImmutable('-1 hour'));
        $response = $this->client->request('GET', $this->url . '/' . $course->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($course->getTitle(), $html);
        $this->assertStringContainsString($post->getTitle(), $response->filter('main.min-w-0 > ol')->text());
    }

    public function testCourseDetailPageWithUnpublishedPosts(): void
    {
        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course, published: new \DateTimeImmutable('+1 day'));
        $this->assertGreaterThan(new \DateTimeImmutable(), $post->getPublishedAt());
        $response = $this->client->request('GET', $this->url . '/' . $course->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($course->getTitle(), $html);
        $this->assertStringNotContainsString($post->getTitle(), $response->filter('main')->text());
    }

    public function testCourseDetailPageNotFound(): void
    {
        $response = $this->client->request('GET', $this->url . '/non-existent-course');
        $this->assertResponseStatusCodeSame(404);
    }

}
