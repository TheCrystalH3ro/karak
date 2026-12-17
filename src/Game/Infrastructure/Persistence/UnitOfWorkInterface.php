<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Persistence;

interface UnitOfWorkInterface
{
    public function commit() : void;
}
