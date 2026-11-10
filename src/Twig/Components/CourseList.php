<?php

namespace App\Twig\Components;

use App\Entity\Course;
use App\Entity\PostCategory;
use App\Enum\CourseLevelEnum;
use App\Repository\CourseRepository;
use App\Repository\PostCategoryRepository;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Lists:CourseList', template: 'components/lists/course_list.html.twig')]
class CourseList
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public string $search = '';

    #[LiveProp(writable: true)]
    public string $selectedCategory = '';

    #[LiveProp(writable: true)]
    public string $selectedLevel = '';

    public function __construct(
        private CourseRepository $courseRepository,
        private PostCategoryRepository $categoryRepository,
    ) {
    }

    /**
     * @return list<Course>
     */
    public function getCourses(): array
    {
        $queryBuilder = $this->courseRepository->createQueryBuilder('c')
            ->where('c.published = true');

        if ('' !== trim($this->search)) {
            $queryBuilder
                ->andWhere('LOWER(c.title) LIKE :search')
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

        /** @var list<Course> $result */
        $result = $queryBuilder->orderBy('c.createdAt', 'DESC')->getQuery()->getResult();

        return $result;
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
