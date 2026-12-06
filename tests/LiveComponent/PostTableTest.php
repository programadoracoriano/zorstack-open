<?php

namespace App\Tests\LiveComponent;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class PostTableTest extends WebTestCase
{
    use InteractsWithLiveComponents;
    use TestFactoryTrait;
    use WebHelperTrait;
    protected KernelBrowser $client;

    public function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
    }

    public function testPostTableContentWithoutCourseExists(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();

        $post = $this->createTestPost();

        $postTableComponent = $this->createLiveComponent('Tables:PostTable', [], $this->client)
        ->actingAs($user);

        $translationMessage = $this->trans('admin.posts.noPosts');
        $response = $postTableComponent->render()->toString();
        $this->assertStringContainsString($post->getTitle(), $response);
        $this->assertStringContainsString((string) $post->getId(), $response);
        $this->assertStringNotContainsString($translationMessage, $response);
    }

    public function testPostTableContentWithoutCourseNotExists(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();

        $postTableComponent = $this->createLiveComponent('Tables:PostTable', [
            'context' => 'posts',
        ], $this->client)->actingAs($user);

        $translationMessage = $this->trans('admin.posts.noPosts');
        $response = $postTableComponent->render()->toString();
        $this->assertStringNotContainsString('NonExistingTitle', $response);
        $this->assertStringNotContainsString('123456', $response);
        $this->assertStringContainsString($translationMessage, $response);
    }

    public function testPostTableContentWithCourseExists(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();
        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course);

        $postTableComponent = $this->createLiveComponent('Tables:PostTable', [
            'courseId' => (string) $course->getId(),
        ], $this->client)->actingAs($user);

        $translationMessage = $this->trans('admin.posts.noPosts');
        $response = $postTableComponent->render()->toString();
        $this->assertStringContainsString($post->getTitle(), $response);
        $this->assertStringContainsString((string) $post->getId(), $response);
        $this->assertStringNotContainsString($translationMessage, $response);
    }

    public function testPostTableContentWithCourseNotExists(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();
        $course = $this->createTestCourse();

        $postTableComponent = $this->createLiveComponent('Tables:PostTable', [
            'courseId' => (string) $course->getId(),
        ], $this->client)->actingAs($user);

        $translationMessage = $this->trans('admin.posts.noPosts');
        $response = $postTableComponent->render()->toString();
        $this->assertStringNotContainsString('NonExistingTitle', $response);
        $this->assertStringNotContainsString('123456', $response);
        $this->assertStringContainsString($translationMessage, $response);
    }

    public function testLiveSearchRendersAndUpdatesWithoutCourseResults(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();


        $this->createTestPost(title: 'Live Components');

        // 1. Test the Tables:PostTable component from start to finish
        $tableComponent = $this->createLiveComponent('Tables:PostTable', ['context' => 'post'], $this->client)
            ->actingAs($user);

        $renderedTable = $tableComponent->render()->toString();
        $crawler = new Crawler($renderedTable);

        self::assertStringContainsString('data-controller="live"', $crawler->html());

        $translationMessage = $this->trans('admin.posts.noPosts');

        // Search with results ('Live')
        $html = $tableComponent->set('query', 'Live')->render()->toString();
        self::assertStringContainsString('Live Components', $html);
        self::assertStringContainsString('data-testid="posts-delete-button"', $html);
        self::assertStringNotContainsString($translationMessage, $html);

        // Search without results ('missing')
        $html = $tableComponent->set('query', 'missing')->render()->toString();
        self::assertStringNotContainsString('data-testid="posts-delete-button"', $html);
        self::assertStringContainsString($translationMessage, $html);
    }

    public function testLiveSearchRendersAndUpdatesWithCourseResults(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $this->client->disableReboot();

        $course = $this->createTestCourse();
        $this->createTestPost(course: $course, title: 'Live Components');

        // 1. Test the Tables:PostTable component from start to finish
        $tableComponent = $this->createLiveComponent('Tables:PostTable', ['courseId' => $course->getId()], $this->client)
            ->actingAs($user);

        $renderedTable = $tableComponent->render()->toString();
        $crawler = new Crawler($renderedTable);

        self::assertStringContainsString('data-controller="live"', $crawler->html());
        self::assertStringContainsString('data-live-direction-param="down"', $renderedTable);

        $translationMessage = $this->trans('admin.posts.noPosts');

        // Search with results ('Live')
        $html = $tableComponent->set('query', 'Live')->render()->toString();
        self::assertStringContainsString('Live Components', $html);
        self::assertStringContainsString('data-testid="posts-delete-button"', $html);
        self::assertStringNotContainsString($translationMessage, $html);

        // Search without results ('missing')
        $html = $tableComponent->set('query', 'missing')->render()->toString();
        self::assertStringNotContainsString('data-testid="posts-delete-button"', $html);
        self::assertStringContainsString($translationMessage, $html);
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
            'direction' => 'up',
        ]);
        self::assertSame(404, $table->response()->getStatusCode());

    }

}
