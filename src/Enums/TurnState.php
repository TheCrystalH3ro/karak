<?php

declare(strict_types=1);

namespace App\Enums;

enum TurnState : string
{
    case Normal = "normal";
    case AwaitingAttack = "awaiting_attack";
    case AwaitingLootChoice = "awaiting_loot_choice";
}
