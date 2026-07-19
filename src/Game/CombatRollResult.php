<?php

declare(strict_types=1);

namespace App\Game;

use App\Enums\CombatResult;

readonly class CombatRollResult
{
    /**
     * @param array<int,int> $rolls
     */
    public function __construct(
        public CombatResult $result,
        public array $rolls
    ) {
    }
}
