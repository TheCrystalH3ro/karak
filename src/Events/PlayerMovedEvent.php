<?php

declare(strict_types=1);

namespace App\Events;

use App\Common\Position;
use App\Entity\DungeonTile;
use App\Entity\Token;

class PlayerMovedEvent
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
}
