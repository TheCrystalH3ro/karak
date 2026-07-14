<?php

declare(strict_types=1);

namespace App\Repository\Fake;

use App\Entity\Models\ProcessedCommand;
use App\Repository\ProcessedCommandRepositoryInterface;
use Override;

final class FakeProcessedCommandRepository implements ProcessedCommandRepositoryInterface
{
    /**
     * @var array<string, ProcessedCommand>
     */
    private array $commands = [];

    #[Override]
    public function get(string $commandId): ?ProcessedCommand
    {
        if (!array_key_exists($commandId, $this->commands))
            return null;

        return $this->commands[$commandId];
    }

    #[Override]
    public function persist(ProcessedCommand $command): void
    {
        $this->commands[$command->getCommandId()] = $command;
    }

    #[Override]
    public function getMostRecent(int $limit): array
    {
        $results = [];

        $commands = $this->commands;
        usort($commands, fn ($a, $b) => $b->getProcessedAt() <=> $a->getProcessedAt());

        for ($i = 0; $i < count($commands); $i++)
        {
            if ($i >= $limit)
                break;

            $results[] = $commands[$i];
        }

        return $results;
    }
}
