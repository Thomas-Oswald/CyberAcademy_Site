<?php

namespace App\Repository;

use App\Entity\Course;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Query;

/**
 * @extends ServiceEntityRepository<Course>
 */
class CourseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Course::class);
    }


    /**
     * @return Course[]
     */
    public function findPublishedWithRelations(): array
    {
        return $this->createQueryBuilder('course')
            ->innerJoin('course.category', 'category')
            ->addSelect('category')
            ->innerJoin('course.level', 'level')
            ->addSelect('level')
            ->andWhere('course.isPublished = :published')
            ->setParameter('published', true)
            ->orderBy('course.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByCategory(string $name): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->andWhere('c.name = :name')
            ->andWhere('p.isPublished = true')
            ->setParameter('name', $name)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findForAdminPagination(): Query
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.category', 'cat')
            ->addSelect('cat')
            ->leftJoin('c.level', 'l')
            ->addSelect('l')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery();
    }
}
