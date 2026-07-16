<?php

declare(strict_types=1);

namespace App\Game\ActionResults;

use App\Common\Position;
use App\Entity\DungeonTile;
use App\Entity\Token;

class MoveResult
{
    public function __construct(
        public Position $from,
        public Position $to,
        public ?DungeonTile $tilePlaced = null,
        public ?Token $tokenPlaced = null,
        public bool $endsTurn = false
    ) {
    }
}
