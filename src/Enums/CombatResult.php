<?php

declare(strict_types=1);

namespace App\Enums;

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
