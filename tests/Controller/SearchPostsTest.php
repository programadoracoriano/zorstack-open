<?php

namespace App\Tests\Controller;

use App\Entity\Course;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\PostRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Twig\Environment;

class SearchPostsTest extends WebTestCase
{
    use InteractsWithLiveComponents;

    public function testLiveSearchRendersAndUpdatesResults(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $courseId = Uuid::v4()->toRfc4122();
        $course = (new Course())->setTitle('Symfony');
        $post = (new Post())->setTitle('Live Components')->setCourse($course)->setPosition(1);
        $repository = $this->createMock(PostRepository::class);
        $repository->expects(self::exactly(3))
            ->method('findBySearchQueryAndCourse')
            ->willReturnMap([
                ['Live', $courseId, [$post]],
                ['missing', $courseId, []],
                ['0', $courseId, []],
            ]);
        self::getContainer()->set(PostRepository::class, $repository);

        $user = (new User())->setEmail('admin@example.test')->setRoles(['ROLE_ADMIN']);
        $provider = $this->createStub(UserProviderInterface::class);
        $provider->method('refreshUser')->willReturn($user);
        $provider->method('supportsClass')->willReturn(true);
        self::getContainer()->set('security.user.provider.concrete.app_user_provider', $provider);

        self::getContainer()->get(RequestStack::class)->push(Request::create('/admin/courses/detail'));
        $initialHtml = self::getContainer()->get(Environment::class)->render('admin/course/detail.html.twig', ['course' => $course]);
        self::assertStringContainsString('data-controller="live"', $initialHtml);
        self::assertStringContainsString('data-model="query"', $initialHtml);
        self::assertStringContainsString('type="importmap"', $initialHtml);
        self::getContainer()->get(RequestStack::class)->pop();

        $component = $this->createLiveComponent('SearchPosts', ['courseId' => $courseId], $client)
            ->actingAs($user);
        self::assertStringNotContainsString('Live Components', $component->render()->toString());
        $html = $component->set('query', 'Live')->render()->toString();
        self::assertStringContainsString('Live Components', $html);
        self::assertStringContainsString('Symfony', $html);
        self::assertStringContainsString('Posição: 1', $html);
        self::assertStringContainsString('Nenhum post encontrado para "missing"', $component->set('query', 'missing')->render()->toString());
        self::assertStringContainsString('Nenhum post encontrado para "0"', $component->set('query', '0')->render()->toString());
        self::assertStringNotContainsString('Nenhum post encontrado', $component->set('query', '')->render()->toString());
    }

    public function testLiveSearchRequiresAdminAccess(): void
    {
        $client = self::createClient();
        $this->expectException(AccessDeniedException::class);
        $this->createLiveComponent('SearchPosts', ['courseId' => Uuid::v4()->toRfc4122()], $client)->render();
    }
}
