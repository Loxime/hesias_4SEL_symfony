<?php

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Topic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * Top-level comments of a topic, newest first. Answers are loaded lazily by the template.
     *
     * A comment whose parent belongs to another topic is also treated as top-level,
     * otherwise it would never be displayed.
     *
     * @return Comment[]
     */
    public function findRootCommentsForTopic(Topic $topic): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('a')
            ->join('c.author', 'a')
            ->leftJoin('c.parent', 'p')
            ->where('c.topic = :topic')
            ->andWhere('p.id IS NULL OR p.topic <> :topic')
            ->setParameter('topic', $topic)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @param Topic[] $topics
     *
     * @return array<int, int> topic id => number of comments
     */
    public function countByTopics(array $topics): array
    {
        if ([] === $topics) {
            return [];
        }

        $rows = $this->createQueryBuilder('c')
            ->select('IDENTITY(c.topic) AS topicId', 'COUNT(c.id) AS total')
            ->where('c.topic IN (:topics)')
            ->setParameter('topics', $topics)
            ->groupBy('c.topic')
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(fn (array $r) => [(int) $r['topicId'], (int) $r['total']], $rows), 1, 0);
    }
}
