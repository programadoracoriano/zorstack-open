<?php

namespace App\Repository;

use App\Entity\Course;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Course>
 */
class CourseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Course::class);
    }

    public function createPublishedFilterQueryBuilder(
        ?string $parentCategory = null,
        ?string $childCategory = null,
        string $search = ''
    ): QueryBuilder {
        $qb = $this->createQueryBuilder('c')
        ->leftJoin('c.category', 'cat')
        ->addSelect('cat')
        ->leftJoin('cat.parent', 'parent')
        ->addSelect('parent')
        ->where('c.published = :published')
        ->setParameter('published', true)
        ->orderBy('c.createdAt', 'DESC');

        if ($childCategory !== null) {
            $qb->andWhere('cat.slug = :child')
               ->andWhere('parent.slug = :parent')
               ->setParameter('child', $childCategory)
               ->setParameter('parent', $parentCategory);
        } elseif ($parentCategory !== null) {
            $qb->andWhere('cat.slug = :parent OR parent.slug = :parent')
               ->setParameter('parent', $parentCategory);
        }

        if ($search !== '') {
            $qb->andWhere($qb->expr()->orX(
                'LOWER(c.title) LIKE LOWER(:search)',
            ))
            ->setParameter('search', '%' . $search . '%');
        }

        return $qb;
    }

    //    /**
    //     * @return Course[] Returns an array of Course objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Course
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
