<?php

namespace App\Twig\Components;

use App\Entity\Course;
use App\Entity\PostCategory;
use App\Enum\CourseLevelEnum;
use App\Repository\CourseRepository;
use App\Repository\PostCategoryRepository;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Lists:CourseList', template: 'components/lists/course_list.html.twig')]
class CourseList
{
    use DefaultActionTrait;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $search = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $selectedCategory = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $selectedLevel = '';

    #[LiveProp(url: true)]
    public int $page = 1;

    public function __construct(
        private CourseRepository $courseRepository,
        private PostCategoryRepository $categoryRepository,
        private PaginatorInterface $paginator,
    ) {
    }

    public function resetPage(): void
    {
        $this->page = 1;
    }

    /**
     * @return SlidingPagination<int, Course>
     */
    public function getCourses(): SlidingPagination
    {
        $queryBuilder = $this->courseRepository->createQueryBuilder('c')
            ->where('c.published = true');

        if ('' !== trim($this->search)) {
            $queryBuilder
                ->andWhere('LOWER(c.title) LIKE :search OR LOWER(c.metaDescription) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower(trim($this->search)).'%');
        }

        if ($this->selectedCategory) {
            $queryBuilder
                ->join('c.category', 'cat')
                ->andWhere('cat.slug = :slug')
                ->setParameter('slug', $this->selectedCategory);
        }

        if ($level = CourseLevelEnum::tryFrom($this->selectedLevel)) {
            $queryBuilder
                ->andWhere('c.level = :level')
                ->setParameter('level', $level);
        }

        $pagination = $this->paginator->paginate(
            $queryBuilder->orderBy('c.createdAt', 'DESC')->getQuery(),
            max(1, $this->page),
            9
        );
        if (!$pagination instanceof SlidingPagination) {
            throw new \LogicException('Expected a sliding pagination for the public course list.');
        }

        $pagination->setUsedRoute('public_learn');
        $pagination->setParam('search', '' === trim($this->search) ? null : trim($this->search));
        $pagination->setParam('selectedCategory', '' === $this->selectedCategory ? null : $this->selectedCategory);
        $pagination->setParam('selectedLevel', '' === $this->selectedLevel ? null : $this->selectedLevel);

        return $pagination;
    }

    /**
     * @return list<PostCategory>
     */
    public function getCategories(): array
    {
        return $this->categoryRepository->findAll();
    }

    /**
     * @return list<CourseLevelEnum>
     */
    public function getLevels(): array
    {
        return CourseLevelEnum::cases();
    }
}
