<?php

declare(strict_types=1);

namespace App\Events;

use App\Common\Position;
use App\Entity\DungeonTile;
use App\Entity\Token;
use App\Enums\TurnState;
use Override;

class PlayerMovedEvent extends GameEvent
{
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $userId,
        public readonly Position $from,
        public readonly Position $to,
        public readonly TurnState $turnState,
        public readonly int $movesRemaining,
        public readonly ?DungeonTile $tilePlaced = null,
        public readonly ?Token $tokenPlaced = null
    ) {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function getEventType(): string
    {
        return 'PlayerMoved';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'userId' => $this->userId,
            'position' => $this->to->toArray(),
            'turnState' => $this->turnState->value,
            'movesRemaining' => $this->movesRemaining,
            'tilePlaced' => $this->tilePlaced?->serialize(),
            'tokenPlaced' => $this->tokenPlaced?->toPublicArray()
        ];
    }
}
