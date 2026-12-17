<?php

declare(strict_types=1);

namespace App\Game\Application;

use App\Game\Application\Event\CombatResultEvent;
use App\Game\Application\Event\DiceRollEvent;
use App\Game\Application\Event\GameEvent;
use App\Game\Application\Event\InventoryChangedEvent;
use App\Game\Application\Event\PlayerMovedEvent;
use App\Game\Application\Event\TokenChangedEvent;
use App\Game\Application\Event\TurnChangedEvent;
use App\Game\Application\View\InventoryView;
use App\Game\Domain\Combat\Event\DiceRolled;
use App\Game\Domain\Dungeon\Event\TokenChanged;
use App\Game\Domain\DomainEvent;
use App\Game\Domain\Event\CombatResolved;
use App\Game\Domain\Event\PlayerMoved;
use App\Game\Domain\Inventory\Event\InventoryChanged;
use App\Game\Domain\Turn\Event\TurnChanged;
use LogicException;

final class GameEventTranslator
{
    public function translate(DomainEvent $event, string $commandId): GameEvent
    {
        $published = match (true)
        {
            $event instanceof PlayerMoved => new PlayerMovedEvent(
                $event->gameId->value, $commandId, $event->playerId->value, $event->from, $event->to, $event->turnState, $event->movesRemaining, $event->tilePlaced, $event->tokenPlaced
            ),
            $event instanceof DiceRolled => new DiceRollEvent($event->gameId->value, $commandId, $event->playerId->value, $event->rolls->values()),
            $event instanceof CombatResolved => new CombatResultEvent($event->gameId->value, $commandId, $event->playerId->value, $event->result, $event->heroHealth->value, $event->turnState, $event->newPosition, $event->loot, $event->lootOutcome),
            $event instanceof TokenChanged => new TokenChangedEvent($event->gameId->value, $commandId, $event->position, $event->token),
            $event instanceof InventoryChanged => new InventoryChangedEvent($event->gameId->value, $commandId, $event->playerId->value, InventoryView::of($event->inventory)),
            $event instanceof TurnChanged => new TurnChangedEvent($event->gameId->value, $commandId, $event->active->value, $event->turnState, $event->movesRemaining, $event->turnNumber),
            default => throw new LogicException('Neznámy doménový event ' . $event::class)
        };

        $published->stamp($event->version->value);

        return $published;
    }
}
