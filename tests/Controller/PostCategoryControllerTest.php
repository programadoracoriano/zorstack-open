<?php

namespace App\Tests\Controller;

use App\Controller\Admin\PostCategoryController;
use App\Dto\Post\PostCategoryInput;
use App\Entity\PostCategory;
use App\Repository\PostCategoryRepository;
use App\Service\Post\PostCategoryService;
use App\Form\Post\PostCategoryType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class PostCategoryControllerTest extends ControllerUnitTestCase
{
    public function testListPostCategoryRendersPaginatedCategories(): void
    {
        $query = $this->createStub(Query::class);
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(self::once())->method('orderBy')->with('p.id', 'DESC')->willReturnSelf();
        $queryBuilder->expects(self::once())->method('getQuery')->willReturn($query);

        $repository = $this->createMock(PostCategoryRepository::class);
        $repository->expects(self::once())->method('createQueryBuilder')->with('p')->willReturn($queryBuilder);

        $categories = $this->createStub(PaginationInterface::class);
        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(self::once())->method('paginate')->with($query, 2, 10)->willReturn($categories);

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())
            ->method('render')
            ->with('admin/post-category/list.html.twig', ['categories' => $categories])
            ->willReturn('<h1>Categories</h1>');

        $controller = $this->createController();
        $this->setControllerServices($controller, ['twig' => $twig]);

        $response = $controller->listPostCategory(Request::create('/posts/categories?page=2'), $repository, $paginator);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<h1>Categories</h1>', $response->getContent());
    }

    public function testCreateRendersFormWhenNotSubmitted(): void
    {
        $formView = new FormView();
        $form = $this->createMock(FormInterface::class);
        $form->expects(self::once())->method('handleRequest')->willReturnSelf();
        $form->expects(self::atLeastOnce())->method("isSubmitted")->willReturn(false);
        $form->expects(self::once())->method('createView')->willReturn($formView);

        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->expects(self::once())
            ->method('create')
            ->with(PostCategoryType::class, self::isInstanceOf(PostCategoryInput::class), [
                'current_category_id' => null,
            ])
            ->willReturn($form);

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())
            ->method('render')
            ->with('admin/post-category/create_edit.html.twig', ['form' => $formView, 'isCreate' => true])
            ->willReturn('<form></form>');

        $controller = $this->createController();
        $this->setControllerServices($controller, ['form.factory' => $formFactory, 'twig' => $twig]);

        $response = $controller->createPostCategory(Request::create('/posts/category/create'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<form></form>', $response->getContent());
    }

    public function testCreatePersistsValidCategoryAndRedirects(): void
    {
        $form = $this->createStub(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        $service = $this->createMock(PostCategoryService::class);
        $service->expects(self::once())->method('createPostCategory')->with(self::isInstanceOf(PostCategoryInput::class));
        $router = $this->createRouter('/posts/categories');
        $router->expects(self::once())->method('generate')->with('admin_post_categories_list')->willReturn('/posts/categories');

        $controller = $this->createController($service);
        $this->setControllerServices($controller, ['form.factory' => $formFactory, 'router' => $router]);

        $response = $controller->createPostCategory(Request::create('/posts/category/create', 'POST'));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/posts/categories', $response->headers->get('Location'));
    }

    public function testEditRendersMappedCategory(): void
    {
        $category = new PostCategory();
        $input = new PostCategoryInput();
        $mapper = $this->createMock(ObjectMapperInterface::class);
        $mapper->expects(self::once())->method('map')->with($category, PostCategoryInput::class)->willReturn($input);

        $formView = new FormView();
        $form = $this->createMock(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(false);
        $form->expects(self::once())->method('createView')->willReturn($formView);
        $formFactory = $this->createMock(FormFactoryInterface::class);
        $formFactory->expects(self::once())
            ->method('create')
            ->with(PostCategoryType::class, $input, ['current_category_id' => $category->getId()])
            ->willReturn($form);

        $twig = $this->createMock(\Twig\Environment::class);
        $twig->expects(self::once())
            ->method('render')
            ->with('admin/post-category/create_edit.html.twig', ['form' => $formView, 'isCreate' => false])
            ->willReturn('<form></form>');

        $controller = $this->createController(mapper: $mapper);
        $this->setControllerServices($controller, ['form.factory' => $formFactory, 'twig' => $twig]);

        $response = $controller->editPostCategory(Request::create('/posts/category/edit'), $category, $this->createStub(EntityManagerInterface::class));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<form></form>', $response->getContent());
    }

    public function testEditUpdatesValidCategoryAndRedirects(): void
    {
        $category = new PostCategory();
        $input = new PostCategoryInput();
        $mapper = $this->createMock(ObjectMapperInterface::class);
        $mapper->expects(self::once())->method('map')->with($category, PostCategoryInput::class)->willReturn($input);

        $form = $this->createStub(FormInterface::class);
        $form->method('handleRequest')->willReturnSelf();
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(true);
        $formFactory = $this->createStub(FormFactoryInterface::class);
        $formFactory->method('create')->willReturn($form);

        $service = $this->createMock(PostCategoryService::class);
        $service->expects(self::once())->method('updatePostCategory')->with($category, $input);
        $router = $this->createRouter('/posts/categories');
        $router->expects(self::once())->method('generate')->with('admin_post_categories_list')->willReturn('/posts/categories');
        $request = Request::create('/posts/category/edit', 'POST');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $controller = $this->createController($service, $mapper);
        $this->setControllerServices($controller, [
            'form.factory' => $formFactory,
            'router' => $router,
            'request_stack' => $requestStack,
        ]);

        $response = $controller->editPostCategory($request, $category, $this->createStub(EntityManagerInterface::class));

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/posts/categories', $response->headers->get('Location'));
        self::assertSame(['feedback.messages.categorySuccessUpdated'], $request->getSession()->getFlashBag()->get('success'));
    }

    public function testDeleteOnlyRemovesCategoryWithValidCsrfToken(): void
    {
        $category = new PostCategory();
        $service = $this->createMock(PostCategoryService::class);
        $service->expects(self::once())->method('deletePostCategory')->with($category);
        $csrfManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfManager->expects(self::once())
            ->method('isTokenValid')
            ->with(self::callback(static fn (CsrfToken $token): bool => $token->getId() === 'delete' . $category->getId() && $token->getValue() === 'valid'))
            ->willReturn(true);
        $router = $this->createRouter('/posts/categories');
        $router->expects(self::once())->method('generate')->with('admin_post_categories_list')->willReturn('/posts/categories');
        $request = Request::create('/posts/category/delete', 'POST', ['_token' => 'valid']);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $controller = $this->createController($service);
        $this->setControllerServices($controller, [
            'security.csrf.token_manager' => $csrfManager,
            'router' => $router,
            'request_stack' => $requestStack,
        ]);

        $response = $controller->deletePostCategory($request, $category);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/posts/categories', $response->headers->get('Location'));
        self::assertSame(['feedback.messages.categorySuccessDeleted'], $request->getSession()->getFlashBag()->get('success'));
    }

    public function testDeleteDoesNotRemoveCategoryWithInvalidCsrfToken(): void
    {
        $category = new PostCategory();
        $service = $this->createMock(PostCategoryService::class);
        $service->expects(self::never())->method('deletePostCategory');
        $csrfManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfManager->expects(self::once())->method('isTokenValid')->willReturn(false);
        $router = $this->createRouter('/posts/categories');
        $router->expects(self::once())->method('generate')->willReturn('/posts/categories');

        $controller = $this->createController($service);
        $this->setControllerServices($controller, [
            'security.csrf.token_manager' => $csrfManager,
            'router' => $router,
        ]);

        $response = $controller->deletePostCategory(Request::create('/posts/category/delete', 'POST'), $category);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/posts/categories', $response->headers->get('Location'));
    }

    private function translator(): \Symfony\Contracts\Translation\TranslatorInterface
    {
        $translator = $this->createStub(\Symfony\Contracts\Translation\TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return $translator;
    }

    private function createController(
        ?PostCategoryService $service = null,
        ?ObjectMapperInterface $mapper = null,
    ): PostCategoryController {
        return new PostCategoryController(
            $service ?? $this->createStub(PostCategoryService::class),
            $mapper ?? $this->createStub(ObjectMapperInterface::class),
            $this->translator(),
        );
    }
}
