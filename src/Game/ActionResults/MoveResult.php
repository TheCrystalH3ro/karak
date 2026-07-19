<?php

declare(strict_types=1);

namespace App\Game\ActionResults;

use App\Common\Position;
use App\Entity\DungeonTile;
use App\Entity\Token;
use App\Game\ActionResult;

final class MoveResult implements ActionResult
{
    public function __construct(
        public Position $from,
        public Position $to,
        public ?DungeonTile $tilePlaced = null,
        public ?Token $tokenPlaced = null,
        public bool $startedCombat = false
    ) {
    }
}
