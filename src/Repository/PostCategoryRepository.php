<?php

namespace App\Repository;

use App\Entity\PostCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PostCategory>
 */
class PostCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PostCategory::class);
    }
    /**
     * @return list<PostCategory>
     */
    public function getParentCategories(): array
    {
        /** @var list<PostCategory> $categories */
        $categories = $this->createQueryBuilder('c')
        ->where('c.parent IS NULL')
        ->orderBy('c.name', 'ASC')
        ->getQuery()
        ->getResult();

        return $categories;
    }

    /**
     * @return list<PostCategory>
     */
    public function getChildCategories(PostCategory $parent): array
    {
        /** @var list<PostCategory> $categories */
        $categories = $this->createQueryBuilder('c')
            ->where('c.parent = :parent')
            ->setParameter('parent', $parent)
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $categories;
    }
    //    /**
    //     * @return PostCategory[] Returns an array of PostCategory objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?PostCategory
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
