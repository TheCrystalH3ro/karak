<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Fake;

use App\Game\Infrastructure\Persistence\UnitOfWorkInterface;
use Override;

final class FakeUnitOfWork implements UnitOfWorkInterface
{
    private int $counter = 0;

    #[Override]
    public function commit(): void
    {
        $this->counter++;
    }

    public function getCommitCount() : int
    {
        return $this->counter;
    }
}
