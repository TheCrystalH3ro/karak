<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OutboxMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OutboxMessage::class);
    }

    /** @return list<OutboxMessage> */
    public function findPending(int $limit): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.publishedAt IS NULL')
            ->andWhere('m.failedAt IS NULL')
            ->orderBy('m.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function deletePublishedBefore(\DateTimeImmutable $threshold): int
    {
        return (int) $this->createQueryBuilder('m')
            ->delete()
            ->where('m.publishedAt IS NOT NULL')
            ->andWhere('m.publishedAt < :t')
            ->setParameter('t', $threshold)
            ->getQuery()
            ->execute();
    }
}
