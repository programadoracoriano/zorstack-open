<?php

namespace App\Twig\Components;

use App\Entity\Post;
use App\Repository\PostCategoryRepository;
use App\Repository\PostRepository;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Lists:ArticleList', template: 'components/lists/article_list.html.twig')]
class ArticleList
{
    use DefaultActionTrait;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $selectedCategory = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $sortOrder = 'DESC';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $search = '';

    #[LiveProp(url: true)]
    public int $page = 1;

    public function __construct(
        private PostRepository $postRepository,
        private PostCategoryRepository $categoryRepository,
        private PaginatorInterface $paginator,
    ) {
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    /**
     * @return SlidingPagination<int, Post>
     */
    public function getPosts(): SlidingPagination
    {
        $queryBuilder = $this->postRepository->createQueryBuilder('p')
        ->where('p.publishedAt IS NOT NULL')
        ->andWhere('p.publishedAt <= :now')
        ->setParameter('now', new \DateTimeImmutable())
        ->orderBy('p.publishedAt', 'DESC');

        if ('' !== trim($this->search)) {
            $queryBuilder
                ->andWhere('LOWER(p.title) LIKE :search OR LOWER(p.metaDescription) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower(trim($this->search)).'%');
        }

        if ($this->selectedCategory) {
            $queryBuilder
                ->join('p.category', 'c')
                ->andWhere('c.slug = :slug')
                ->setParameter('slug', $this->selectedCategory);
        }

        $queryBuilder->orderBy('p.createdAt', $this->sortOrder);

        $pagination = $this->paginator->paginate(
            $queryBuilder->getQuery(),
            max(1, $this->page),
            9
        );
        if (!$pagination instanceof SlidingPagination) {
            throw new \LogicException('Expected a sliding pagination for the public articles list.');
        }

        $pagination->setUsedRoute('public_article_list');
        $pagination->setParam('selectedCategory', '' === $this->selectedCategory ? null : $this->selectedCategory);
        $pagination->setParam('sortOrder', $this->sortOrder);
        $pagination->setParam('search', '' === trim($this->search) ? null : trim($this->search));

        return $pagination;
    }
    /**
     * @return array<int, object>
     */
    public function getCategories(): array
    {
        return $this->categoryRepository->findAll();
    }
}
