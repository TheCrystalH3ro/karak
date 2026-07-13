<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Tokens\MonsterToken;
use App\Enums\CombatResult;
use App\Game\Dice;

class CombatResolver
{
    public function __construct(
        private readonly Dice $dice
    )
    {}

    public function resolveCombat(MonsterToken $monster) : CombatResult
    {
        $roll1 = $this->dice->roll();
        $roll2 = $this->dice->roll();

        $damage = $roll1 + $roll2;

        switch($damage <=> $monster->getStrength())
        {
            case 1:
                return CombatResult::VICTORY;
            case -1:
                return CombatResult::DEFEAT;
            case 0:
            default:
                return CombatResult::DRAW;
        }
    }
}