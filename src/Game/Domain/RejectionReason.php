<?php

declare(strict_types=1);

namespace App\Game\Domain;

use App\Game\Domain\Turn\TurnState;
use LogicException;

enum RejectionReason: string
{
    case NotYourTurn = 'not_your_turn';
    case AwaitingAttack = 'awaiting_attack';
    case AwaitingLootChoice = 'awaiting_loot_choice';
    case NotAwaitingAttack = 'not_awaiting_attack';
    case NotAwaitingLootChoice = 'not_awaiting_loot_choice';
    case MovementBlocked = 'movement_blocked';
    case InventoryFull = 'inventory_full';
    case InvalidDiscard = 'invalid_discard';
    case NothingToPickUp = 'nothing_to_pick_up';
    case NoChest = 'no_chest';
    case NoKey = 'no_key';
    case GameFinished = 'game_finished';

    public static function blockedBy(TurnState $current): self
    {
        return match ($current) {
            TurnState::Normal => throw new LogicException('Normal stav nikdy neblokuje'),
            TurnState::AwaitingAttack => self::AwaitingAttack,
            TurnState::AwaitingLootChoice => self::AwaitingLootChoice
        };
    }

    public static function expecting(TurnState $expected): self
    {
        return match($expected) {
            TurnState::Normal => throw new LogicException("Normal stav sa nikdy nečaká"),
            TurnState::AwaitingAttack => self::NotAwaitingAttack,
            TurnState::AwaitingLootChoice => self::NotAwaitingLootChoice
        };
    }
}
