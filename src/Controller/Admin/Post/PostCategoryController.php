<?php

namespace App\Controller\Admin\Post;

use App\Dto\Admin\Post\PostCategoryInput;
use App\Form\Admin\PostCategoryType;
use App\Repository\PostCategoryRepository;
use App\Repository\PostRepository;
use App\Security\Voter\UserAuthVoter;
use App\Service\Admin\PostCategoryService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PostCategoryController extends AbstractController {

    public function __construct(readonly PostCategoryService $postCategoryService) {}

    #[Route('/posts/categories', name: 'admin_post_categories_list', methods: ['GET'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'Não tens permissão para ver os artigos.')]
    public function listPostCategory(Request $request, PostCategoryRepository $postCategoryRepository, PaginatorInterface $paginator): Response {
        $query = $postCategoryRepository->createQueryBuilder('p')
            ->orderBy('p.id', 'DESC')
            ->getQuery();
        $postCategories = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            1
        );
        return $this->render('admin/post/category/list.html.twig', [
            'categories' => $postCategories,
        ]);
    }

    #[Route('/posts/categories/create', name: 'admin_post_categories_create', methods: ['GET', 'POST'])]
    #[IsGranted(UserAuthVoter::VIEW, message: 'Não tens permissão para ver as categorias.')]
    public function createPostCategory(Request $request): Response {
        $category = new PostCategoryInput();
        $form = $this->createForm(PostCategoryType::class, $category);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->postCategoryService->createPostCategory($category);
            return $this->redirectToRoute('admin_post_categories_list');
        }
        return $this->render('admin/post/category/create.html.twig', [
            'controller_name' => 'PostController',
            'form' => $form->createView()
        ]);
    }
}