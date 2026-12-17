<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

readonly class CombatRollResult
{
    public function __construct(
        public CombatResult $result,
        public DiceRolls $rolls
    ) {
    }
}
