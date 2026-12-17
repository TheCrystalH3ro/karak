<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn;

enum TurnState : string
{
    case Normal = "normal";
    case AwaitingAttack = "awaiting_attack";
    case AwaitingLootChoice = "awaiting_loot_choice";
}
