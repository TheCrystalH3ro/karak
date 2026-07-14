<?php

declare(strict_types=1);

namespace App\Repository\Doctrine;

use App\Entity\Models\HeroRecord;
use App\Repository\HeroRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Override;

class DoctrineHeroRepository extends ServiceEntityRepository implements HeroRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HeroRecord::class);
    }

    #[Override]
    public function save(HeroRecord $hero): void
    {
        $em = $this->getEntityManager();
        $em->persist($hero);
        $em->flush();
    }

    #[Override]
    public function persist(HeroRecord $hero): void
    {
        $this->getEntityManager()->persist($hero);
    }

    #[Override]
    public function get(int $id): ?HeroRecord
    {
        return $this->find($id);
    }

    #[Override]
    public function findByGameSessionAndUser(int $gameSessionId, int $userId): ?HeroRecord
    {
        return $this->findOneBy(['gameSession' => $gameSessionId, 'user' => $userId]);
    }
}
