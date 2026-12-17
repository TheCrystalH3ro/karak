<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

use App\Game\Application\Port\ProcessedCommands;
use Doctrine\ORM\EntityManagerInterface;
use Override;

final class DoctrineProcessedCommands implements ProcessedCommands
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    #[Override]
    public function has(string $commandId): bool
    {
        return $this->em->getRepository(ProcessedCommand::class)->findOneBy(['commandId' => $commandId]) !== null;
    }

    #[Override]
    public function add(string $commandId): void
    {
        $this->em->persist(new ProcessedCommand($commandId));
    }
}
