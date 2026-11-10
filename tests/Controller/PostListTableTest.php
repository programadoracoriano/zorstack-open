<?php

namespace App\Tests\Controller;

use App\Entity\Course;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\PostRepository;
use App\Service\Post\PostService;
use App\Service\Course\CourseService;
use App\Dto\Post\PostInput;
use App\Dto\Course\CourseInput;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Repository\DefaultRepositoryFactory;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Twig\Environment;

class PostListTableTest extends WebTestCase
{
    use InteractsWithLiveComponents;

    public function setUp(): void
    {
        self::bootKernel(['environment' => 'test']);

    }

    public function testPostsPageKeepsPaginationAndContextSpecificActions(): void
    {
        $client = static::createClient();


        $post = (new Post())->setTitle('Post with course')->setCourse(new Course());
        $post->setCreatedAt();
        $otherPost = (new Post())->setTitle('Post without course');
        $otherPost->setCreatedAt();
        $request = Request::create('/admin/posts?page=2');
        $request->attributes->set('_route', 'admin_post_list');
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get(RequestStack::class)->push($request);
        $pagination = $this->pagination([$post], 2, 1, 2);
        $this->configurePagination($pagination);

        $html = self::getContainer()->get(Environment::class)->render('admin/post/list.html.twig');
        $crawler = new Crawler($html);
        self::assertStringContainsString('Post with course', $html);
        self::assertStringNotContainsString('Post without course', $html);
        self::assertCount(0, $crawler->filter('[data-live-action-param="move"]'));
        self::assertCount(1, $crawler->filter('a[href="/admin/posts/'.$post->getId().'"]'));
        self::assertCount(1, $crawler->filter('a[href="/admin/posts/'.$post->getId().'/edit"]'));
        self::assertStringContainsString('/admin/posts/'.$post->getId().'/delete', $html);
        self::assertStringNotContainsString('courseId=', $html);
        self::assertCount(1, $crawler->filter('#global-delete-modal'));
        self::assertStringContainsString('page=1', $html);
    }

    public function testPostsContextRejectsMoveActions(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $post = (new Post())->setCourse(new Course());
        $post->setCreatedAt();
        $pagination = $this->pagination([$post], 1, 10, 1);
        $this->configurePagination($pagination);
        $service = $this->createMock(PostService::class);
        $service->expects(self::never())->method('movePost');
        self::getContainer()->set(PostService::class, $service);
        $user = (new User())->setEmail('admin@example.test')->setRoles(['ROLE_ADMIN']);
        $provider = $this->createStub(UserProviderInterface::class);
        $provider->method('refreshUser')->willReturn($user);
        $provider->method('supportsClass')->willReturn(true);
        self::getContainer()->set('security.user.provider.concrete.app_user_provider', $provider);
        $table = $this->createLiveComponent('PostTable', [], $client)->actingAs($user);

        $this->expectException(NotFoundHttpException::class);
        $table->call('move', ['postId' => (string) $post->getId(), 'direction' => 'up']);
    }

    public function testEmptyPostsPageShowsEmptyState(): void
    {
        self::bootKernel();
        $request = Request::create('/admin/posts');
        $request->attributes->set('_route', 'admin_post_list');
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get(RequestStack::class)->push($request);
        $pagination = $this->pagination([], 1, 10, 0);
        $this->configurePagination($pagination);

        $html = self::getContainer()->get(Environment::class)->render('admin/post/list.html.twig');
        self::assertCount(0, (new Crawler($html))->filter('[data-live-action-param="move"]'));
        self::assertCount(1, (new Crawler($html))->filter('tbody tr td[colspan="3"]'));
    }

    public function testSearchAcrossAllPostsAndPaginateMatches(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required for the in-memory database test.');
        }

        $client = self::createClient();
        $client->disableReboot();
        $configuration = clone self::getContainer()->get('doctrine')->getManager()->getConfiguration();
        $configuration->setRepositoryFactory(new DefaultRepositoryFactory());
        $manager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $configuration);
        (new SchemaTool($manager))->createSchema([$manager->getClassMetadata(Course::class), $manager->getClassMetadata(Post::class)]);
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($manager);
        self::getContainer()->set(PostRepository::class, new PostRepository($registry));

        for ($i = 1; $i <= 24; ++$i) {
            $post = (new Post())->setTitle($i <= 12 ? 'Needle '.$i : 'Other '.$i)->setSlug('post-'.$i);
            $post->setCreatedAt();
            $manager->persist($post);
        }
        $manager->flush();
        $user = (new User())->setEmail('admin@example.test')->setRoles(['ROLE_ADMIN']);
        $provider = $this->createStub(UserProviderInterface::class);
        $provider->method('refreshUser')->willReturn($user);
        $provider->method('supportsClass')->willReturn(true);
        self::getContainer()->set('security.user.provider.concrete.app_user_provider', $provider);

        $input = $this->createLiveComponent('SearchInput', [], $client)->actingAs($user);
        $input->set('query', 'Needle');
        $this->assertComponentEmitEvent($input, 'coursePostSearchUpdated')
            ->withData(['query' => 'Needle', 'courseId' => null]);

        $table = $this->createLiveComponent('PostTable', ['page' => 2], $client)->actingAs($user);
        $table->emit('coursePostSearchUpdated', ['query' => 'Needle', 'courseId' => null]);
        $html = $table->render()->toString();
        self::assertSame(1, $table->component()->page);
        self::assertSame('Needle', $table->component()->query);
        self::assertCount(10, (new Crawler($html))->filter('tbody tr'));
        self::assertStringNotContainsString('Other ', $html);
        self::assertStringContainsString('query=Needle', $html);
        self::assertStringContainsString('page=2', $html);

        $table->emit('coursePostSearchUpdated', ['query' => 'missing', 'courseId' => null]);
        self::assertCount(1, $table->render()->crawler()->filter('tbody td[colspan="3"]'));
        $table->emit('coursePostSearchUpdated', ['query' => '', 'courseId' => null]);
        self::assertCount(10, $table->render()->crawler()->filter('tbody tr'));

        $request = Request::create('/admin/posts?query=Needle&page=2');
        $request->attributes->set('_route', 'admin_post_list');
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get(RequestStack::class)->push($request);
        $html = self::getContainer()->get(Environment::class)->render('admin/post/list.html.twig');
        self::assertCount(2, (new Crawler($html))->filter('tbody tr'));
        self::assertStringNotContainsString('Other ', $html);
        self::getContainer()->get(RequestStack::class)->pop();
    }

    private function pagination(array $items, int $page, int $limit, int $total): SlidingPagination
    {
        $pagination = new SlidingPagination([]);
        $pagination->setItems($items);
        $pagination->setCurrentPageNumber($page);
        $pagination->setItemNumberPerPage($limit);
        $pagination->setTotalItemCount($total);
        $pagination->setPaginatorOptions(['pageParameterName' => 'page']);
        $pagination->setUsedRoute('admin_post_list');

        return $pagination;
    }

    private function configurePagination(SlidingPagination $pagination): void
    {
        $query = $this->createStub(Query::class);
        $builder = $this->createStub(QueryBuilder::class);
        $builder->method('orderBy')->willReturnSelf();
        $builder->method('getQuery')->willReturn($query);
        $repository = $this->createStub(PostRepository::class);
        $repository->method('createQueryBuilder')->willReturn($builder);
        self::getContainer()->set(PostRepository::class, $repository);
        $paginator = $this->createStub(PaginatorInterface::class);
        $paginator->method('paginate')->willReturn($pagination);
        self::getContainer()->set(PaginatorInterface::class, $paginator);
    }
}
