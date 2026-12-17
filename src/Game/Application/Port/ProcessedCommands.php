<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

interface ProcessedCommands
{
    public function has(string $commandId): bool;

    public function add(string $commandId): void;
}
