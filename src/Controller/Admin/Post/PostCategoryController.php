<?php

namespace App\Controller\Admin\Post;

use App\Dto\Admin\Post\PostCategoryInput;
use App\Entity\PostCategory;
use App\Form\Admin\PostCategoryType;
use App\Repository\PostCategoryRepository;
use App\Security\Voter\UserAuthVoter;
use App\Service\Admin\PostCategoryService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PostCategoryController extends AbstractController
{
    public function __construct(public readonly PostCategoryService $postCategoryService, public readonly ObjectMapperInterface $objectMapper)
    {
    }

    #[Route('/posts/categories', name: 'admin_post_categories_list', methods: ['GET'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'Não tens permissão para ver os artigos.')]
    public function listPostCategory(Request $request, PostCategoryRepository $postCategoryRepository, PaginatorInterface $paginator): Response
    {
        $query = $postCategoryRepository->createQueryBuilder('p')
            ->orderBy('p.id', 'DESC')
            ->getQuery();
        $postCategories = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            10
        );
        return $this->render('admin/post/category/list.html.twig', [
            'categories' => $postCategories,
        ]);
    }

    #[Route('/posts/category/create', name: 'admin_post_categories_create', methods: ['GET', 'POST'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'Não tens permissão para ver as categorias.')]
    public function createPostCategory(Request $request): Response
    {
        $category = new PostCategoryInput();

        $form = $this->createForm(PostCategoryType::class, $category, [
            'current_category_id' => null,
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->postCategoryService->createPostCategory($category);
            return $this->redirectToRoute('admin_post_categories_list');
        }
        return $this->render('admin/post/category/create.html.twig', [
            'form' => $form->createView(),
            'isCreate' => true,
        ]);
    }
    #[Route('posts/category/{id}/edit', name: 'admin_post_categories_edit', methods: ['GET', 'POST'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'Não tens permissão para ver as categorias.')]
    public function editPostCategory(Request $request, PostCategory $postCategory, EntityManagerInterface $em): Response
    {
        $mappedCategory = $this->objectMapper->map($postCategory, PostCategoryInput::class);
        $form = $this->createForm(PostCategoryType::class, $mappedCategory, [
            'current_category_id' => $postCategory->getId(),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->postCategoryService->updatePostCategory($postCategory, $mappedCategory);
            $this->addFlash('success', 'Categoria atualizada com sucesso!');
            return $this->redirectToRoute('admin_post_categories_list');
        }
        return $this->render('admin/post/category/create.html.twig', [
            'form' => $form->createView(),
            'isCreate' => false,
        ]);
    }

    #[Route('posts/category/{id}/delete', name: 'admin_post_categories_delete', methods: ['POST'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'Não tens permissão para ver as categorias.')]
    public function deletePostCategory(Request $request, PostCategory $postCategory): Response
    {
        $token = $request->request->get('_token');
        $tokenString = is_string($token) ? $token : null;

        if ($this->isCsrfTokenValid('delete' . $postCategory->getId(), $tokenString)) {
            $this->postCategoryService->deletePostCategory($postCategory);
            $this->addFlash('success', 'Categoria eliminada com sucesso!');
            return $this->redirectToRoute('admin_post_categories_list');
        }
        return $this->redirectToRoute('admin_post_categories_list');
    }
}
