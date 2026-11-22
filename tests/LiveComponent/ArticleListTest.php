<?php

namespace App\Tests\LiveComponent;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class ArticleListTest extends WebTestCase
{
    use InteractsWithLiveComponents;
    use TestFactoryTrait;
    use WebHelperTrait;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }

    public function testPublishedArticlesArePaginated(): void
    {
        $runId = bin2hex(random_bytes(3));

        for ($i = 1; $i <= 10; ++$i) {
            $this->createTestPost(
                title: 'Article '.$runId.' '.$i,
                slug: 'article-'.$runId.'-'.$i,
                published: new \DateTimeImmutable(),
            );
        }

        $this->createTestPost(
            title: 'Unpublished '.$runId,
            slug: 'unpublished-'.$runId,
            published: null,
        );

        $component = $this->createLiveComponent('Lists:ArticleList', ['page' => 2], $this->client);
        $html = $component->render()->toString();

        self::assertStringContainsString('Article '.$runId, $html);
        self::assertStringNotContainsString('Unpublished '.$runId, $html);
    }

    public function testChangingCategoryResetsPagination(): void
    {
        $category = $this->createTestPostCategory();

        $component = $this->createLiveComponent('Lists:ArticleList', ['page' => 3], $this->client);
        $component->set('selectedCategory', $category->getSlug());

        self::assertSame(1, $component->component()->page);
    }

    public function testChangingSearchTextResetsPagination(): void
    {
        $em = $this->getEntityManager();
        for ($i = 1; $i <= 25; $i++) {
            $article = $this->createTestPost(
                title: "Article {$i}",
                slug: "article-{$i}",
                published: new \DateTimeImmutable(),
            );
        }
        $em->flush();
        $component = $this->createLiveComponent('Lists:ArticleList', ['page' => 3], $this->client);
        $component->set('search', 'Symfony');

        self::assertSame(1, $component->component()->page);
    }
}
