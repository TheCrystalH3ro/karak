<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

final class CombatResolver
{
    public static  function resolve(Strength $strength, Dice $dice) : CombatRollResult
    {
        $rolls = new DiceRolls($dice->roll(), $dice->roll());

        return new CombatRollResult($strength->outcomeFor($rolls->total()), $rolls);
    }
}
