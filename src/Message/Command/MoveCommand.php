<?php

declare(strict_types=1);

namespace App\Message\Command;

use App\Enums\Direction;
use Override;

readonly final class MoveCommand extends ActionCommand
{
    public function __construct(
        string $commandId,
        int $sessionId,
        int $userId,
        public Direction $direction
    ) {
        parent::__construct($commandId, $sessionId, $userId);
    }

    #[Override]
    public function name(): string
    {
        return 'move';
    }
}
