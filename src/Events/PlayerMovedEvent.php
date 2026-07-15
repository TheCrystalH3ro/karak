<?php

declare(strict_types=1);

namespace App\Events;

use App\Common\Position;
use App\Entity\DungeonTile;
use App\Entity\Token;
use Override;

class PlayerMovedEvent implements SerializableEvent
{
    public function __construct(
        public readonly int $userId,
        public readonly int $sessionId,
        public readonly Position $from,
        public readonly Position $to,
        public readonly ?DungeonTile $tilePlaced = null,
        public readonly ?Token $tokenPlaced = null
    ) {
    }

    #[Override]
    public function toPayload(): array
    {
        return [
            'userId' => $this->userId,
            'sessionId' => $this->sessionId,
            'position' => ['x' => $this->to->getX(), 'y' => $this->to->getY()],
            'tilePlaced' => $this->tilePlaced?->serialize(),
            'tokenPlaced' => $this->tokenPlaced?->serialize()
        ];
    }
}
