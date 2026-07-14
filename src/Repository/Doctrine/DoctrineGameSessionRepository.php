<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\Models\GameSession;
use App\Enums\GameState;
use App\Repository\GameSessionRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Override;

/**
 * @extends ServiceEntityRepository<GameSession>
 */
class DoctrineGameSessionRepository extends ServiceEntityRepository implements GameSessionRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameSession::class);
    }

    #[Override]
    public function get(int $id): ?GameSession
    {
        return $this->find($id);
    }

    #[Override]
    public function save(GameSession $session): void
    {
        $em = $this->getEntityManager();
        $em->persist($session);
        $em->flush();
    }

    #[Override]
    public function persist(GameSession $session): void
    {
        $this->getEntityManager()->persist($session);
    }

    #[Override]
    public function findActiveByUserId(int $userId): ?GameSession
    {
        return $this->createQueryBuilder("s")
            ->join('s.heroRecords', 'h')
            ->andWhere('s.status = :status')
            ->andWhere('IDENTITY(h.user) = :userId')
            ->setParameter('status', GameState::Active)
            ->setParameter('userId', $userId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
