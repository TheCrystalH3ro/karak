<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Override;

final class DoctrineUnitOfWork implements UnitOfWorkInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Override]
    public function commit(): void
    {
        $this->entityManager->flush();
    }
}
