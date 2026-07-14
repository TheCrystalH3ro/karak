<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Models\ProcessedCommand;

interface ProcessedCommandRepositoryInterface
{
    public function get(string $commandId) : ?ProcessedCommand;
    public function persist(ProcessedCommand $command) : void;

    /**
     * @return array<ProcessedCommand>
     */
    public function getMostRecent(int $limit) : array;
}
