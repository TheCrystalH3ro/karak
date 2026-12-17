<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use App\Game\Domain\Turn\TurnState;
use Override;

final class TurnChangedEvent extends GameEvent
{
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $activeUserId,
        public readonly TurnState $turnState,
        public readonly int $movesRemaining,
        public readonly int $turnNumber
    )
    {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function eventType(): string
    {
        return 'TurnChanged';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'activeUserId' => $this->activeUserId,
            'turnState' => $this->turnState,
            'movesRemaining' => $this->movesRemaining,
            'turnNumber' => $this->turnNumber
        ];
    }
}
