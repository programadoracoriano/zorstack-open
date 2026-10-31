<?php

namespace App\Tests\Controller;

use App\Controller\Admin\Post\PostController;
use App\Dto\Admin\Post\PostInput;
use App\Entity\Post;
use App\Entity\User;
use App\Form\Admin\PostType;
use App\Repository\PostRepository;
use App\Service\Admin\PostService;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class PostControllerTest extends ControllerUnitTestCase
{
    public function testListPostsRendersPaginatedPosts(): void
    {
        $query = $this->createStub(Query::class);
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(self::once())->method('orderBy')->with('p.id', 'DESC')->willReturnSelf();
        $queryBuilder->expects(self::once())->method('getQuery')->willReturn($query);
        $repository = $this->createMock(PostRepository::class);
        $repository->expects(self::once())->method('createQueryBuilder')->with('p')->willReturn($queryBuilder);
        $posts = $this->createStub(PaginationInterface::class);
        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(self::once())->method('paginate')->with($query, 3, 10)->willReturn($posts);
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())->method('render')
            ->with('admin/post/list.html.twig', ['posts' => $posts])
            ->willReturn('<h1>Posts</h1>');

        $controller = $this->createController();
        $this->setControllerServices($controller, ['twig' => $twig]);

        $response = $controller->listPosts(Request::create('/admin/posts?page=3'), $repository, $paginator);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<h1>Posts</h1>', $response->getContent());
    }

    public function testCreateRendersFormWhenNotSubmitted(): void
    {
        $postInput = new PostInput();
        $formView = new FormView();
        $form = $this->createMock(FormInterface::class);
        $form->expects(self::once())->method('handleRequest')->willReturnSelf();
        $form->expects(self::once())->method('isSubmitted')->willReturn(false);
        $form->expects(self::once())->method('createView')->willReturn($formView);
        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->expects(self::once())->method('create')->with(PostType::class, $postInput)->willReturn($form);
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())->method('render')
            ->with('admin/post/create.html.twig', ['controller_name' => 'PostController', 'form' => $formView])
            ->willReturn('<form></form>');

        $controller = $this->createController();
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'twig' => $twig,
            ...$this->userServices(new User()),
        ]);

        $response = $controller->createPost($postInput, Request::create('/admin/posts/create'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<form></form>', $response->getContent());
    }

    public function testCreateSavesValidPostAndRedirects(): void
    {
        $postInput = new PostInput();
        $user = new User();
        $form = $this->validForm();
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);
        $service = $this->createMock(PostService::class);
        $service->expects(self::once())->method('createPost')->with($postInput, null, $user);
        $router = $this->createRouter('/admin/posts');
        $router->expects(self::once())->method('generate')->with('admin_post_list')->willReturn('/admin/posts');

        $controller = $this->createController($service);
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'router' => $router,
            ...$this->userServices($user),
        ]);

        $response = $controller->createPost($postInput, Request::create('/admin/posts/create', 'POST'));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/posts', $response->headers->get('Location'));
    }

    public function testUpdateRendersMappedPost(): void
    {
        $post = new Post();
        $postInput = new PostInput();
        $mapper = $this->createMock(ObjectMapperInterface::class);
        $mapper->expects(self::once())->method('map')->with($post, $postInput)->willReturn($postInput);
        $formView = new FormView();
        $form = $this->createMock(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(false);
        $form->expects(self::once())->method('createView')->willReturn($formView);
        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->expects(self::once())->method('create')->with(PostType::class, $postInput)->willReturn($form);
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())->method('render')
            ->with('admin/post/create.html.twig', [
                'controller_name' => 'PostController',
                'form' => $formView,
                'post' => $post,
            ])
            ->willReturn('<form></form>');

        $controller = $this->createController(mapper: $mapper);
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'twig' => $twig,
            ...$this->userServices(new User()),
        ]);

        $response = $controller->updatePost(Request::create('/admin/posts/edit'), $post, $postInput);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<form></form>', $response->getContent());
    }

    public function testUpdateSavesValidPostAndRedirects(): void
    {
        $post = new Post();
        $postInput = new PostInput();
        $user = new User();
        $mapper = $this->createMock(ObjectMapperInterface::class);
        $mapper->expects(self::once())->method('map')->with($post, $postInput)->willReturn($postInput);
        $form = $this->validForm();
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);
        $service = $this->createMock(PostService::class);
        $service->expects(self::once())->method('updatePost')->with($post, $postInput, null, $user);
        $router = $this->createRouter('/admin/posts');
        $router->expects(self::once())->method('generate')->with('admin_post_list')->willReturn('/admin/posts');

        $controller = $this->createController($service, $mapper);
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'router' => $router,
            ...$this->userServices($user),
        ]);

        $response = $controller->updatePost(Request::create('/admin/posts/edit', 'POST'), $post, $postInput);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/posts', $response->headers->get('Location'));
    }

    public function testPostDetailsRendersPost(): void
    {
        $post = new Post();
        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())->method('render')
            ->with('admin/post/preview.html.twig', ['post' => $post])
            ->willReturn('<article></article>');

        $controller = $this->createController();
        $this->setControllerServices($controller, ['twig' => $twig]);

        $response = $controller->postDetails($post);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<article></article>', $response->getContent());
    }

    public function testDeleteRemovesPostWithValidCsrfToken(): void
    {
        $post = new Post();
        $service = $this->createMock(PostService::class);
        $service->expects(self::once())->method('deletePost')->with($post);
        $csrfManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfManager->expects(self::once())->method('isTokenValid')
            ->with(self::callback(static fn (CsrfToken $token): bool => $token->getId() === 'delete' . $post->getId() && $token->getValue() === 'valid'))
            ->willReturn(true);
        $router = $this->createRouter('/admin/posts');
        $router->expects(self::once())->method('generate')->with('admin_post_list')->willReturn('/admin/posts');

        $controller = $this->createController($service);
        $this->setControllerServices($controller, ['security.csrf.token_manager' => $csrfManager, 'router' => $router]);

        $response = $controller->deletePost(Request::create('/admin/posts/delete', 'POST', ['_token' => 'valid']), $post);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/posts', $response->headers->get('Location'));
    }

    public function testDeleteDoesNotRemovePostWithInvalidCsrfToken(): void
    {
        $post = new Post();
        $service = $this->createMock(PostService::class);
        $service->expects(self::never())->method('deletePost');
        $csrfManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfManager->expects(self::once())->method('isTokenValid')->willReturn(false);
        $router = $this->createRouter('/admin/posts');
        $router->expects(self::once())->method('generate')->willReturn('/admin/posts');

        $controller = $this->createController($service);
        $this->setControllerServices($controller, ['security.csrf.token_manager' => $csrfManager, 'router' => $router]);

        $response = $controller->deletePost(Request::create('/admin/posts/delete', 'POST'), $post);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/admin/posts', $response->headers->get('Location'));
    }

    private function createController(
        ?PostService $service = null,
        ?ObjectMapperInterface $mapper = null,
    ): PostController {
        return new PostController(
            $service ?? $this->createStub(PostService::class),
            $mapper ?? $this->createStub(ObjectMapperInterface::class),
        );
    }

    private function validForm(): FormInterface
    {
        $imageField = $this->createMock(FormInterface::class);
        $imageField->expects(self::once())->method('getData')->willReturn(null);

        $form = $this->createMock(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);
        $form->expects(self::once())->method('get')->with('imageFile')->willReturn($imageField);

        return $form;
    }

    private function userServices(User $user): array
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        $tokenStorage = $this->createStub(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);

        return ['security.token_storage' => $tokenStorage];
    }
}
