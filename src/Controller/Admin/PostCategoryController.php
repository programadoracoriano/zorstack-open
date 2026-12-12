<?php

namespace App\Controller\Admin;

use App\Dto\Post\PostCategoryInput;
use App\Entity\PostCategory;
use App\Form\Post\PostCategoryType;
use App\Repository\PostCategoryRepository;
use App\Security\Voter\AdminAuthVoter;
use App\Service\Post\PostCategoryService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class PostCategoryController extends AbstractController
{
    public function __construct(
        public readonly PostCategoryService $postCategoryService,
        public readonly ObjectMapperInterface $objectMapper,
        public readonly TranslatorInterface $translator
    ) {
    }

    #[Route('/admin/posts/categories', name: 'admin_post_categories_list', methods: ['GET'])]
    #[IsGranted(AdminAuthVoter::VIEW, message: 'admin.common.noPermissions')]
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
        return $this->render('admin/post-category/list.html.twig', [
            'categories' => $postCategories,
        ]);
    }

    #[Route('/admin/posts/categories/create', name: 'admin_post_categories_create', methods: ['GET', 'POST'])]
    #[IsGranted(AdminAuthVoter::CREATE, message: 'admin.common.noPermissions')]
    public function createPostCategory(Request $request): Response
    {
        $category = new PostCategoryInput();

        $form = $this->createForm(PostCategoryType::class, $category, [
            'current_category_id' => null,
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->postCategoryService->createPostCategory($category);
                $this->addFlash('success', $this->translator->trans('feedback.messages.categorySuccessCreated'));
                return $this->redirectToRoute('admin_post_categories_list');
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/post-category/create_edit.html.twig', [
            'form' => $form,
            'isCreate' => true,
        ], new Response(status:$status));
    }

    #[Route('/admin/posts/categories/{id}/edit', name: 'admin_post_categories_edit', methods: ['GET', 'POST'])]
    #[IsGranted(AdminAuthVoter::EDIT, message: 'admin.common.noPermissions')]
    public function editPostCategory(Request $request, PostCategory $postCategory): Response
    {
        $mappedCategory = $this->objectMapper->map($postCategory, PostCategoryInput::class);
        $form = $this->createForm(PostCategoryType::class, $mappedCategory, [
            'current_category_id' => $postCategory->getId(),
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->postCategoryService->updatePostCategory($postCategory, $mappedCategory);
                $this->addFlash('success', $this->translator->trans('feedback.messages.categorySuccessUpdated'));
                return $this->redirectToRoute('admin_post_categories_list');
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        $status = $form->isSubmitted() && !$form->isValid()
        ? Response::HTTP_UNPROCESSABLE_ENTITY
        : Response::HTTP_OK;
        return $this->render('admin/post-category/create_edit.html.twig', [
            'form' => $form,
            'isCreate' => false,
        ], new Response(status: $status));
    }

    #[Route('/admin/posts/categories/{id}/delete', name: 'admin_post_categories_delete', methods: ['POST'])]
    #[IsGranted(AdminAuthVoter::DELETE, message: 'admin.common.noPermissions')]
    public function deletePostCategory(Request $request, PostCategory $postCategory): Response
    {
        $token = $request->request->get('_token');
        $tokenString = is_string($token) ? $token : null;

        if ($this->isCsrfTokenValid('delete' . $postCategory->getId(), $tokenString)) {
            try {
                $this->postCategoryService->deletePostCategory($postCategory);
                $this->addFlash('success', $this->translator->trans('feedback.messages.categorySuccessDeleted'));
            } catch (\Exception $e) {
                $this->addFlash('error', $this->translator->trans('feedback.messages.errorOcurred'));
            }
        }
        return $this->redirectToRoute('admin_post_categories_list');
    }
}
