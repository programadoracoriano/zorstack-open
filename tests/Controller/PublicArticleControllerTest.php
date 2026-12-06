<?php

namespace App\Tests\Controller;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;


class PublicArticleControllerTest extends WebTestCase
{
    use WebHelperTrait;
    use TestFactoryTrait;

    protected KernelBrowser $client;
    protected string $url;
    public function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->url = '/articles';
    }

    public function testArticleListAllWithoutPostsPage(): void
    {
        $expectedText = $this->trans('public.articles.noArticles');
        $response = $this->client->request('GET', $this->url);
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($expectedText, $html);
    }

    public function testArticleListWithCategoryWithoutPostsPage(): void
    {
        $expectedText = $this->trans('public.articles.noArticles');
        $category = $this->createTestPostCategory();
        $response = $this->client->request('GET', $this->url . '/category/' . $category->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($expectedText, $html);
    }

    public function testArticleListWithChildCategoryWithoutPostsPage(): void
    {
        $parentCategory = $this->createTestPostCategory();
        $childCategory = $this->createTestPostCategory(parent: $parentCategory);
        $response = $this->client->request('GET', $this->url . '/category/' . $parentCategory->getSlug() . '/child/' . $childCategory->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($this->trans('public.articles.noArticles'), $html);
    }

    public function testArticleListWithPostsPage(): void
    {
        $post = $this->createTestPost(published: new \DateTimeImmutable('-1 hour'));
        $response = $this->client->request('GET', $this->url);
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($post->getTitle(), $html);
    }

    public function testArticleListWithCategoryWithPostsPage(): void
    {
        $category = $this->createTestPostCategory();
        $post = $this->createTestPost(published: new \DateTimeImmutable('-1 hour'), category: $category);
        $response = $this->client->request('GET', $this->url . '/category/' . $category->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($post->getTitle(), $html);
    }

    public function testArticleListWithChildCategoryWithPostsPage(): void
    {
        $parentCategory = $this->createTestPostCategory();
        $childCategory = $this->createTestPostCategory(parent: $parentCategory);
        $post = $this->createTestPost(published: new \DateTimeImmutable('-1 hour'), category: $childCategory);
        $response = $this->client->request('GET', $this->url . '/category/' . $parentCategory->getSlug() . '/child/' . $childCategory->getSlug());
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($post->getTitle(), $html);
    }

    public function testArticleListWithPaginationPage(): void
    {
        $posts = [];
        for ($i = 0; $i < 15; $i++) {
            $posts[] = $this->createTestPost(published: new \DateTimeImmutable('-1 hour'), flush: false);
        }
        $this->getEntityManager()->flush();
        $response = $this->client->request('GET', $this->url . '?page=2');
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($posts[14]->getTitle(), $html);
    }

    public function testArticleListWithCategoryWithPaginationPage(): void
    {
        $category = $this->createTestPostCategory();
        $posts = [];
        for ($i = 0; $i < 15; $i++) {
            $posts[] = $this->createTestPost(published: new \DateTimeImmutable('-1 hour'), category: $category, flush: false);
        }
        $this->getEntityManager()->flush();
        $response = $this->client->request('GET', $this->url . '/category/' . $category->getSlug() . '?page=2');
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($posts[14]->getTitle(), $html);
    }

    public function testArticleListWithChildCategoryWithPaginationPage(): void
    {
        $parentCategory = $this->createTestPostCategory();
        $childCategory = $this->createTestPostCategory(parent: $parentCategory);
        $posts = [];
        for ($i = 0; $i < 15; $i++) {
            $posts[] = $this->createTestPost(published: new \DateTimeImmutable('-1 hour'), category: $childCategory, flush: false);
        }
        $this->getEntityManager()->flush();
        $response = $this->client->request('GET', $this->url . '/category/' . $parentCategory->getSlug() . '/child/' . $childCategory->getSlug() . '?page=2');
        $html = $response->html();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString($posts[14]->getTitle(), $html);
    }

}