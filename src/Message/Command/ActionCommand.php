<?php

declare(strict_types=1);

namespace App\Message\Command;

readonly abstract class ActionCommand
{
    public function __construct(
        public string $commandId,
        public int $sessionId,
        public int $userId
    ) {
    }

    abstract public function name(): string;
}
