<?php

namespace App\Repository;

use App\Entity\Topic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Topic>
 */
class TopicRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Topic::class);
    }

    /**
     * @return Topic[]
     */
    public function findLatest(int $page, int $limit): array
    {
        return $this->createQueryBuilder('t')
            ->addSelect('a', 'c')
            ->join('t.author', 'a')
            ->join('t.category', 'c')
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Topic[]
     */
    public function search(string $query, int $limit = 10): array
    {
        return $this->createQueryBuilder('t')
            ->addSelect('c')
            ->join('t.category', 'c')
            ->where('t.title LIKE :q')
            ->setParameter('q', '%'.addcslashes($query, '%_\\').'%')
            ->orderBy('t.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
