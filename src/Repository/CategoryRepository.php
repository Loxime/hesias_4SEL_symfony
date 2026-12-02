<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Topic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * Categories with the most topics.
     *
     * @return list<array{category: Category, topicCount: int}>
     */
    public function findPopular(int $limit = 8): array
    {
        $rows = $this->createQueryBuilder('c')
            ->select('c AS category', 'COUNT(t.id) AS topicCount')
            ->join(Topic::class, 't', 'WITH', 't.category = c')
            ->groupBy('c.id')
            ->orderBy('topicCount', 'DESC')
            ->addOrderBy('c.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_map(fn (array $r) => ['category' => $r['category'], 'topicCount' => (int) $r['topicCount']], $rows);
    }
}
