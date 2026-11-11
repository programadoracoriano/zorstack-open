<?php

namespace App\Tests\Controller;

use App\Tests\Helper\TestFactoryTrait;
use App\Tests\Helper\WebHelperTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class CoursePostTableTest extends WebTestCase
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
    public function testCoursePageRendersPostTableAndDeleteUrl(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);

        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course);
        $component = $this->createLiveComponent(
            name: 'Tables:PostTable',
            data: ['courseId' => (string) $course->getId()],
            client: $this->client
        )->actingAs($user);
        $rendered = $component->render();
        $crawler = $rendered->crawler();
        $expectedDeleteUrl = $this->urlGenerator('admin_post_delete', [
            'id' => (string) $post->getId(),
            'courseId' => (string) $course->getId(),
        ]);
        $button = $crawler->filter('button[onclick^="openDeleteModal"]');
        self::assertCount(1, $button);
        self::assertStringContainsString($expectedDeleteUrl, $button->attr('onclick'));
        $button = $crawler->filter('.deleteButton');
        self::assertCount(1, $button);
        $html = $this->client->getResponse()->getContent();
        $crawler = new Crawler($html);
        self::assertCount(1, $crawler->filter('[data-controller~="live"] #global-delete-modal'));
        self::assertCount(1, $crawler->filter('button[onclick^="openDeleteModal"]'));
        self::assertCount(2, $crawler->filter('button[data-live-action-param="move"]'));
        self::assertCount(0, $crawler->filter('a[href="/admin/posts/'.$post->getId().'"]'));
    }

    public function testTableRerendersWithCourseSpecificDeleteUrl(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);

        $course = $this->createTestCourse();
        $courseId = (string) $course->getId();
        $post = $this->createTestPost(course: $course);

        $component = $this->createLiveComponent('Tables:PostTable', ['courseId' => $courseId], $this->client)->actingAs($user);
        $rendered = $component->render();
        $crawler = $rendered->crawler();

        self::assertStringContainsString('data-controller="live"', $crawler->html());
        self::assertStringContainsString('/admin/posts/'.$post->getId().'/delete?courseId='.$courseId, $crawler->html());
        self::assertCount(1, ($crawler)->filter('[data-controller~="live"] #global-delete-modal'));
    }

    public function testSearchInputEmitsAndTableFiltersAndResets(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $this->client->loginUser($user);
        $course = $this->createTestCourse();
        $courseId = (string) $course->getId();
        $this->createTestPost(course: $course);


        $input = $this->createLiveComponent('Inputs:SearchInput', ['courseId' => $courseId, 'context' => 'post'], $this->client)->actingAs($user);
        $input->set('query', 'Live');
        $this->assertComponentEmitEvent($input, 'coursePostSearchUpdated')
            ->withData(['query' => 'Live', 'courseId' => $courseId]);
        $events = json_decode($input->render()->crawler()->filter('[data-live-events-to-emit-value]')->attr('data-live-events-to-emit-value'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('PostTable', $events[0]['componentName']);

        $table = $this->createLiveComponent('Tables:PostTable', ['courseId' => $courseId], $this->client)->actingAs($user);
        $html = $table->emit('coursePostSearchUpdated', ['query' => 'Live', 'courseId' => $courseId])->render()->toString();
        self::assertStringContainsString('data-controller="live"', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => 'missing', 'courseId' => $courseId])->render()->toString();
        self::assertStringNotContainsString('Live Components', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => '0', 'courseId' => $courseId])->render()->toString();
        self::assertStringNotContainsString('Live Components', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => '', 'courseId' => $courseId])->render()->toString();
        self::assertStringContainsString('data-controller="live"', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => 'missing', 'courseId' => Uuid::v4()->toRfc4122()])->render()->toString();
        self::assertStringContainsString('data-controller="live"', $html);
    }

    public function testTableRejectsAnonymousRequests(): void
    {
        self::ensureKernelShutdown();
        $client = $this->client;
        $this->expectException(AccessDeniedException::class);
        $this->createLiveComponent('Tables:PostTable', ['courseId' => Uuid::v4()->toRfc4122()], $client)->render();
    }

    public function testSearchInputRejectsAnonymousRequests(): void
    {
        self::ensureKernelShutdown();
        $client = $this->client;
        $this->expectException(AccessDeniedException::class);
        $this->createLiveComponent('Inputs:SearchInput', ['courseId' => Uuid::v4()->toRfc4122(), 'context' => 'post'], $client)->render();
    }

    public function testMoveActionUpdatesFilteredTable(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $course = $this->createTestCourse();
        $courseId = (string) $course->getId();
        $this->createTestPost(course: $course, title: 'Live First');
        $second = $this->createTestPost(course: $course, title: 'Live Second');
        $table = $this->createLiveComponent('Tables:PostTable', ['courseId' => $courseId], $this->client)->actingAs($user);
        $table->set('query', 'Live');

        $html = $table->call('move', ['postId' => (string) $second->getId(), 'direction' => 'up'])->render()->toString();

        self::assertLessThan(strpos($html, 'Live First'), strpos($html, 'Live Second'));
        self::assertSame('Live', $table->component()->query);
        $crawler = new Crawler($html);
        self::assertCount(2, $crawler->filter('button[data-live-action-param="move"][data-live-direction-param="up"]'));
        self::assertCount(2, $crawler->filter('button[data-live-action-param="move"][data-live-direction-param="down"]'));
    }

    public function testMoveRejectsPostsFromAnotherCourse(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $courseA = $this->createTestCourse();
        $courseB = $this->createTestCourse();

        $postFromCourseA = $this->createTestPost(course: $courseA);

        $table = $this->createLiveComponent(
            name: 'Tables:PostTable',
            data: ['courseId' => (string) $courseB->getId()],
            client: $this->client
        )->actingAs($user);

        $this->expectException(NotFoundHttpException::class);

        $table->call('move', [
            'postId' => (string) $postFromCourseA->getId(),
            'direction' => 'up',
        ]);
    }

    public function testMoveRejectsInvalidDirections(): void
    {
        $user = $this->createTestUser(roles: ['ROLE_ADMIN']);
        $course = $this->createTestCourse();
        $post = $this->createTestPost(course: $course);

        $table = $this->createLiveComponent(
            name: 'Tables:PostTable',
            data: ['courseId' => (string) $course->getId()],
            client: $this->client
        )->actingAs($user);

        $this->expectException(BadRequestHttpException::class);

        $table->call('move', [
            'postId' => (string) $post->getId(),
            'direction' => 'sideways',
        ]);
    }
}
