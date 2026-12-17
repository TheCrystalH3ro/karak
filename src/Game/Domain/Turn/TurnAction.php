<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn;

enum TurnAction
{
    case Move;
    case Attack;
    case ResolveLoot;
    case PickUp;
    case OpenChest;

    public function requiredState(): TurnState
    {
        return match ($this)
        {
            self::Move, self::PickUp, self::OpenChest => TurnState::Normal,
            self::Attack => TurnState::AwaitingAttack,
            self::ResolveLoot => TurnState::AwaitingLootChoice
        };
    }
}
