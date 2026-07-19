<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Tokens\MonsterToken;
use App\Enums\CombatResult;
use App\Game\CombatRollResult;
use App\Game\Dice;

class CombatResolver
{
    public function __construct(
        private readonly Dice $dice
    )
    {}

    public function resolveCombat(MonsterToken $monster) : CombatRollResult
    {
        $roll1 = $this->dice->roll();
        $roll2 = $this->dice->roll();

        $damage = $roll1 + $roll2;

        $result = match ($damage <=> $monster->getStrength())
        {
            1 => CombatResult::VICTORY,
            0 => CombatResult::DRAW,
            -1 => CombatResult::DEFEAT,
        };

        return new CombatRollResult(
            $result,
            [$roll1, $roll2]
        );
    }
}
