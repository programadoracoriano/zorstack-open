<?php

namespace App\Twig\Components;

use App\Entity\Post;
use App\Repository\PostCategoryRepository;
use App\Repository\PostRepository;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Lists:ArticleList', template: 'components/lists/article_list.html.twig')]
class ArticleList
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public string $selectedCategory = '';

    #[LiveProp(writable: true)]
    public string $sortOrder = 'DESC';

    public function __construct(
        private PostRepository $postRepository,
        private PostCategoryRepository $categoryRepository,
    ) {
    }
    /**
    * @return list<Post>
    */
    public function getPosts(): array
    {
        $queryBuilder = $this->postRepository->createQueryBuilder('p')
            ->where('p.published = true');

        if ($this->selectedCategory) {
            $queryBuilder
                ->join('p.category', 'c')
                ->andWhere('c.slug = :slug')
                ->setParameter('slug', $this->selectedCategory);
        }

        $queryBuilder->orderBy('p.createdAt', $this->sortOrder);

        /** @var list<Post> $posts */
        $posts = $queryBuilder->getQuery()->getResult();
        return $posts;
    }
    /**
     * @return array<int, object>
     */
    public function getCategories(): array
    {
        return $this->categoryRepository->findAll();
    }
}
