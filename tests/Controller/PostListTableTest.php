<?php

namespace App\Tests\Controller;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class PostListTableTest extends WebTestCase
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

    public function testPostsPageKeepsPaginationAndContextSpecificActions(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);
        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course);

        $url = $this->urlGenerator('admin_post_list');
        $crawler = $this->client->request('GET', $url);
        $showUrl = $this->urlGenerator('admin_post_details', ['id' => $post->getId()]);
        $editUrl = $this->urlGenerator('admin_post_edit', ['id' => $post->getId()]);
        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-live-action-param="move"]'));
        self::assertCount(1, $crawler->filter(sprintf('a[href="%s"]', $showUrl)));
        self::assertCount(1, $crawler->filter(sprintf('a[href="%s"]', $editUrl)));
        self::assertCount(1, $crawler->filter('#global-delete-modal'));
    }

    public function testMoveActionDeniedForRegularUser(): void
    {
        $post = $this->createTestPost();
        $user = $this->createTestUser(roles: ['ROLE_USER']);

        $table = $this->createLiveComponent('Tables:PostTable', [], $this->client)
            ->actingAs($user);

        $this->client->catchExceptions(true);

        $table->call('move', [
            'postId' => (string) $post->getId(),
            'direction' => 'up',
        ]);
        self::assertSame(404, $table->response()->getStatusCode());
    }

    public function testPostsContextRejectsMoveActions(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course);
        $table = $this->createLiveComponent('Tables:PostTable', [], $this->client);
        $this->client->catchExceptions(true);
        $table->call('move', [
            'postId' => (string) $post->getId(),
            'direction' => 'up'
        ]);
        self::assertSame(404, $table->response()->getStatusCode());

    }

    public function testEmptyPostsPageShowsEmptyState(): void
    {

        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);
        $this->pushSimulatedRoute('admin_post_list');

        $html = $this->environmentHtml('admin/post/list.html.twig');
        $crawler = new Crawler($html);
        $expectedEmptyMessage = $this->trans('admin.posts.noPosts');

        self::assertCount(0, $crawler->filter('[data-live-action-param="move"]'));
        self::assertStringContainsString($expectedEmptyMessage, $crawler->filter('table, .empty-state')->text());
    }

    public function testSearchAcrossAllPostsAndPaginateMatches(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);
        $this->pushSimulatedRoute('admin_post_list');

        $runId = bin2hex(random_bytes(3));

        for ($i = 1; $i <= 24; ++$i) {
            $this->createTestPost(
                title: $i <= 12 ? 'Needle '.$i : 'Other '.$i,
                slug: 'post-'.$runId.'-'.$i,
            );
        }

        $table = $this->createLiveComponent('Tables:PostTable', ['page' => 2], $this->client);
        $table->emit('coursePostSearchUpdated', [
            'query' => 'Needle',
            'courseId' => null,
        ]);

        self::assertSame(1, $table->component()->page);
        self::assertSame('Needle', $table->component()->query);

        $crawler = $table->render()->crawler();
        self::assertCount(10, $crawler->filter('tbody tr'));
        self::assertStringNotContainsString('Other ', $table->render()->toString());
    }

    public function testPostTableFiltersBySearchQueryAndResetsPage(): void
    {
        $admin = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($admin);
        $this->pushSimulatedRoute('admin_post_list');


        $runId = bin2hex(random_bytes(3));

        for ($i = 1; $i <= 24; ++$i) {
            $this->createTestPost(
                title: $i <= 12 ? 'Needle '.$i : 'Other '.$i,
                slug: 'post-'.$runId.'-'.$i,
            );
        }
        $table = $this->createLiveComponent('Tables:PostTable', ['page' => 2], $this->client);

        $this->pushSimulatedRoute('admin_post_list');

        $table->emit('coursePostSearchUpdated', [
        'query' => 'Needle',
        'courseId' => null,
        ]);

        self::assertSame(1, $table->component()->page);
        self::assertSame('Needle', $table->component()->query);

        $crawler = $table->render()->crawler();
        self::assertCount(10, $crawler->filter('tbody tr'));
        self::assertStringNotContainsString('Other ', $table->render()->toString());
    }
}
