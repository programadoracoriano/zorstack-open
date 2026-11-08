<?php

namespace App\Tests\Controller;

use App\Entity\Course;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\PostRepository;
use App\Service\Admin\PostService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Twig\Environment;

class CoursePostTableTest extends WebTestCase
{
    use InteractsWithLiveComponents;

    public function testCoursePageRendersPostTableAndDeleteUrl(): void
    {
        self::bootKernel();
        $course = (new Course())->setTitle('Symfony');
        $post = (new Post())->setTitle('Live Components')->setPosition(1);
        $post->setCreatedAt();
        $course->addPost($post);

        $repository = $this->createMock(PostRepository::class);
        $repository->expects(self::once())
            ->method('findBy')
            ->with(['course' => (string) $course->getId()], ['position' => 'ASC', 'id' => 'ASC'])
            ->willReturn([$post]);
        self::getContainer()->set(PostRepository::class, $repository);

        $request = Request::create('/admin/courses/detail');
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get(RequestStack::class)->push($request);
        $html = self::getContainer()->get(Environment::class)->render('admin/course/detail.html.twig', ['course' => $course]);

        self::assertStringContainsString('Live Components', $html);
        self::assertStringContainsString('/admin/posts/'.$post->getId().'/delete?courseId='.$course->getId(), $html);
        $crawler = new Crawler($html);
        self::assertCount(1, $crawler->filter('[data-controller~="live"] #global-delete-modal'));
        self::assertCount(1, $crawler->filter('button[onclick^="openDeleteModal"]'));
        self::assertCount(2, $crawler->filter('button[data-live-action-param="move"]'));
        self::assertCount(0, $crawler->filter('a[href="/admin/posts/'.$post->getId().'"]'));
    }

    public function testTableRerendersWithCourseSpecificDeleteUrl(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $course = (new Course())->setTitle('Symfony');
        $courseId = (string) $course->getId();
        $post = (new Post())->setTitle('Live Components')->setPosition(1)->setCourse($course);
        $post->setCreatedAt();

        $repository = $this->createMock(PostRepository::class);
        $repository->method('findBy')->willReturn([$post]);
        $repository->expects(self::once())
            ->method('findBySearchQueryAndCourse')
            ->with('Live', $courseId)
            ->willReturn([$post]);
        self::getContainer()->set(PostRepository::class, $repository);

        $user = $this->authenticatedAdmin();
        $component = $this->createLiveComponent('PostTable', ['courseId' => $courseId], $client)->actingAs($user);
        $html = $component->set('query', 'Live')->render()->toString();

        self::assertStringContainsString('Live Components', $html);
        self::assertStringContainsString('/admin/posts/'.$post->getId().'/delete?courseId='.$courseId, $html);
        self::assertCount(1, (new Crawler($html))->filter('[data-controller~="live"] #global-delete-modal'));
    }

    public function testSearchInputEmitsAndTableFiltersAndResets(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $course = (new Course())->setTitle('Symfony');
        $courseId = (string) $course->getId();
        $post = (new Post())->setTitle('Live Components')->setPosition(1)->setCourse($course);
        $post->setCreatedAt();

        $repository = $this->createMock(PostRepository::class);
        $repository->method('findBy')->willReturn([$post]);
        $repository->expects(self::exactly(3))
            ->method('findBySearchQueryAndCourse')
            ->willReturnMap([
                ['Live', $courseId, [$post]],
                ['missing', $courseId, []],
                ['0', $courseId, []],
            ]);
        self::getContainer()->set(PostRepository::class, $repository);
        $user = $this->authenticatedAdmin();

        $input = $this->createLiveComponent('SearchInput', ['courseId' => $courseId], $client)->actingAs($user);
        $input->set('query', 'Live');
        $this->assertComponentEmitEvent($input, 'coursePostSearchUpdated')
            ->withData(['query' => 'Live', 'courseId' => $courseId]);
        $events = json_decode($input->render()->crawler()->filter('[data-live-events-to-emit-value]')->attr('data-live-events-to-emit-value'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('PostTable', $events[0]['componentName']);

        $table = $this->createLiveComponent('PostTable', ['courseId' => $courseId], $client)->actingAs($user);
        $html = $table->emit('coursePostSearchUpdated', ['query' => 'Live', 'courseId' => $courseId])->render()->toString();
        self::assertStringContainsString('Live Components', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => 'missing', 'courseId' => $courseId])->render()->toString();
        self::assertStringNotContainsString('Live Components', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => '0', 'courseId' => $courseId])->render()->toString();
        self::assertStringNotContainsString('Live Components', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => '', 'courseId' => $courseId])->render()->toString();
        self::assertStringContainsString('Live Components', $html);
        $html = $table->emit('coursePostSearchUpdated', ['query' => 'missing', 'courseId' => Uuid::v4()->toRfc4122()])->render()->toString();
        self::assertStringContainsString('Live Components', $html);
    }

    public function testTableRejectsAnonymousRequests(): void
    {
        $client = self::createClient();
        $this->expectException(AccessDeniedException::class);
        $this->createLiveComponent('PostTable', ['courseId' => Uuid::v4()->toRfc4122()], $client)->render();
    }

    public function testSearchInputRejectsAnonymousRequests(): void
    {
        $client = self::createClient();
        $this->expectException(AccessDeniedException::class);
        $this->createLiveComponent('SearchInput', ['courseId' => Uuid::v4()->toRfc4122()], $client)->render();
    }

    public function testMoveActionUpdatesFilteredTable(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $course = (new Course())->setTitle('Symfony');
        $courseId = (string) $course->getId();
        $first = (new Post())->setTitle('Live First')->setPosition(0)->setCourse($course);
        $second = (new Post())->setTitle('Live Second')->setPosition(1)->setCourse($course);
        $first->setCreatedAt();
        $second->setCreatedAt();
        $repository = $this->createMock(PostRepository::class);
        $repository->method('findBy')->willReturn([$first, $second]);
        $repository->expects(self::once())->method('find')->with((string) $second->getId())->willReturn($second);
        $repository->expects(self::atLeastOnce())->method('findBySearchQueryAndCourse')->with('Live', $courseId)->willReturnCallback(
            static fn () => 0 === $second->getPosition() ? [$second, $first] : [$first, $second]
        );
        self::getContainer()->set(PostRepository::class, $repository);
        $service = $this->createMock(PostService::class);
        $service->expects(self::once())->method('movePost')->with($second, 'up')->willReturnCallback(
            static function () use ($first, $second): void {
                $first->setPosition(1);
                $second->setPosition(0);
            }
        );
        self::getContainer()->set(PostService::class, $service);
        $user = $this->authenticatedAdmin();
        $table = $this->createLiveComponent('PostTable', ['courseId' => $courseId], $client)->actingAs($user);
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
        $client = self::createClient();
        $client->disableReboot();
        $post = (new Post())->setCourse(new Course());
        $repository = $this->createMock(PostRepository::class);
        $repository->method('findBy')->willReturn([]);
        $repository->expects(self::once())->method('find')->willReturn($post);
        self::getContainer()->set(PostRepository::class, $repository);
        $service = $this->createMock(PostService::class);
        $service->expects(self::never())->method('movePost');
        self::getContainer()->set(PostService::class, $service);
        $user = $this->authenticatedAdmin();
        $table = $this->createLiveComponent('PostTable', ['courseId' => Uuid::v4()->toRfc4122()], $client)->actingAs($user);

        $this->expectException(NotFoundHttpException::class);
        $table->call('move', ['postId' => (string) $post->getId(), 'direction' => 'up']);
    }

    public function testMoveRejectsInvalidDirections(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $repository = $this->createStub(PostRepository::class);
        $repository->method('findBy')->willReturn([]);
        self::getContainer()->set(PostRepository::class, $repository);
        $user = $this->authenticatedAdmin();
        $table = $this->createLiveComponent('PostTable', ['courseId' => Uuid::v4()->toRfc4122()], $client)->actingAs($user);

        $this->expectException(BadRequestHttpException::class);
        $table->call('move', ['postId' => Uuid::v4()->toRfc4122(), 'direction' => 'sideways']);
    }

    private function authenticatedAdmin(): User
    {
        $user = (new User())->setEmail('admin@example.test')->setRoles(['ROLE_ADMIN']);
        $provider = $this->createStub(UserProviderInterface::class);
        $provider->method('refreshUser')->willReturn($user);
        $provider->method('supportsClass')->willReturn(true);
        self::getContainer()->set('security.user.provider.concrete.app_user_provider', $provider);

        return $user;
    }
}
