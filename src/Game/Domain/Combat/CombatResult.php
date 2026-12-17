<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat;

enum CombatResult
{
    case VICTORY;
    case DRAW;
    case DEFEAT;

    function toString() : string
    {
        return strtolower($this->name);
    }
}
