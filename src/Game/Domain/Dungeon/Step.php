<?php

declare(strict_types=1);

namespace App\Game\Domain\Dungeon;

final readonly class Step
{
    public function __construct(
        public Position $from,
        public Position $to,
        public ?Tile $tilePlaced = null,
        public ?Token $tokenPlaced = null,
        public bool $startedCombat = false
    ) {
    }
}
