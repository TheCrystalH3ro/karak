<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\Models\ProcessedCommand;
use App\Repository\ProcessedCommandRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Override;

class DoctrineProcessedCommandRepository extends ServiceEntityRepository implements ProcessedCommandRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        return parent::__construct($registry, ProcessedCommand::class);
    }

    #[Override]
    public function get(string $commandId): ?ProcessedCommand
    {
        return $this->find($commandId);
    }

    #[Override]
    public function persist(ProcessedCommand $command): void
    {
        $this->getEntityManager()->persist($command);
    }

    #[Override]
    public function getMostRecent(int $limit): array
    {
        return $this->createQueryBuilder('c')
                ->orderBy("c.processedAt")
                ->setMaxResults($limit)
                ->getQuery()
                ->getResult();
    }
}
