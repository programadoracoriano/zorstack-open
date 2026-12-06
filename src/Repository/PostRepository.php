<?php

namespace App\Repository;

use App\Entity\Course;
use App\Entity\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;

/**
 * @extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }
    /**
     * @return array<int, Post>
     */
    public function findBySearchQueryAndCourse(string $query, string $courseId): array
    {
        /** @var array<int, Post> $result */
        $result = $this->createQueryBuilder('p')
            ->andWhere('p.course = :courseId')
            ->andWhere('p.title LIKE :query')
            ->setParameter('courseId', $courseId, UuidType::NAME)
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }
    public function findPublishedBySlugWithCategory(string $slug): ?Post
    {
        /** @var ?Post $post */
        $post = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->addSelect('c')
            ->leftJoin('c.parent', 'parent')
            ->addSelect('parent')
            ->where('p.slug = :slug')
            ->andWhere('p.publishedAt IS NOT NULL')
            ->andWhere('p.publishedAt <= :now')
            ->setParameter('slug', $slug)
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getOneOrNullResult();

        return $post;
    }

    /**
     * @return list<Post>
     */
    public function findPublishedByCourse(Course $course): array
    {
        $query = $this->createQueryBuilder('p')
            ->andWhere('p.course = :course')
            ->andWhere('p.publishedAt IS NOT NULL')
            ->andWhere('p.publishedAt <= :now')
            ->setParameter('course', $course->getId(), UuidType::NAME)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery();
        /** @var list<Post> $posts */
        $posts = $query->getResult();

        return $posts;
    }

    public function createPublishedFilterQueryBuilder(
        ?string $parentCategory = null,
        ?string $childCategory = null,
        string $search = ''
    ): QueryBuilder {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->addSelect('c')
            ->leftJoin('c.parent', 'parent')
            ->addSelect('parent')
            ->where('p.publishedAt IS NOT NULL')
            ->andWhere('p.publishedAt <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('p.publishedAt', 'DESC');

        if ($childCategory !== null) {
            $qb->andWhere('c.slug = :child')
               ->andWhere('parent.slug = :parent')
               ->setParameter('child', $childCategory)
               ->setParameter('parent', $parentCategory);
        } elseif ($parentCategory !== null) {
            $qb->andWhere('c.slug = :parent OR parent.slug = :parent')
               ->setParameter('parent', $parentCategory);
        }

        if ($search !== '') {
            $qb->andWhere($qb->expr()->orX(
                'LOWER(p.title) LIKE LOWER(:search)',
                'LOWER(p.body) LIKE LOWER(:search)'
            ))
            ->setParameter('search', '%' . $search . '%');
        }

        return $qb;
    }
    public function findPublishedBySearch(?string $search): QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->where('p.publishedAt IS NOT NULL')
            ->andWhere('p.publishedAt <= :now')
            ->setParameter('now', new \DateTimeImmutable());

        if ($search !== '') {
            $qb->andWhere($qb->expr()->orX(
                'LOWER(p.title) LIKE LOWER(:search)',
                'LOWER(p.body) LIKE LOWER(:search)'
            ))
            ->setParameter('search', '%' . $search . '%');
        }

        return $qb;

    }
}
