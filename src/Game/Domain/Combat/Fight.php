<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

use App\Game\Domain\Item\Item;

final readonly class Fight
{
    public function __construct(
        public CombatResult $result,
        public DiceRolls $rolls,
        public ?Item $drop = null,
    ) {
    }
}
