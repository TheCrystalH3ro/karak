<?php

declare(strict_types=1);

namespace App\Events;

use Override;

final class TurnChangedEvent extends GameEvent
{
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $activeUserId,
        public readonly int $movesRemaining,
        public readonly int $turnNumber
    )
    {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function getEventType(): string
    {
        return 'TurnChanged';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'activeUserId' => $this->activeUserId,
            'movesRemaining' => $this->movesRemaining,
            'turnNumber' => $this->turnNumber
        ];
    }
}
