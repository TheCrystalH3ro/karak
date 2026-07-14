<?php

declare(strict_types=1);

namespace App\Message\Command;

use App\Enums\Direction;

readonly final class MoveCommand
{
    public function __construct(
        public string $commandId,
        public int $sessionId,
        public int $userId,
        public Direction $direction
    ) {
    }
}
