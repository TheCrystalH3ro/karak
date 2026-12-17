<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Application\Port\ProcessedCommands;
use Override;

final class InMemoryProcessedCommands implements ProcessedCommands
{
    /** @var array<string, true> */
    private array $ids = [];

    #[Override]
    public function has(string $commandId): bool
    {
        return isset($this->ids[$commandId]);
    }

    #[Override]
    public function add(string $commandId): void
    {
        $this->ids[$commandId] = true;
    }
}
