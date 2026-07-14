<?php

declare(strict_types=1);

namespace App\Entity\Models;

use App\Repository\Doctrine\DoctrineProcessedCommandRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DoctrineProcessedCommandRepository::class)]
#[ORM\Table(name: "processed_commands")]
class ProcessedCommand
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $commandId;

    #[ORM\Column()]
    private \DateTimeImmutable $processedAt;

    public function __construct(string $commandId)
    {
        $this->commandId = $commandId;
        $this->processedAt = new \DateTimeImmutable();
    }

    public function getCommandId() : string
    {
        return $this->commandId;
    }

    public function getProcessedAt() : \DateTimeImmutable
    {
        return $this->processedAt;
    }
}
