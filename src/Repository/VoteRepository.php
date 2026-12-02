<?php

namespace App\Repository;

use App\Entity\Vote;
use App\Entity\Topic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vote>
 */
class VoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vote::class);
    }

    /**
     * Sum of votes for every comment of a topic.
     *
     * @return array<int, int> comment id => score
     */
    public function getScoresForTopic(Topic $topic): array
    {
        $rows = $this->createQueryBuilder('v')
            ->select('IDENTITY(v.comment) AS commentId', 'SUM(v.value) AS score')
            ->join('v.comment', 'c')
            ->where('c.topic = :topic')
            ->setParameter('topic', $topic)
            ->groupBy('v.comment')
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(fn (array $r) => [(int) $r['commentId'], (int) $r['score']], $rows), 1, 0);
    }
}
