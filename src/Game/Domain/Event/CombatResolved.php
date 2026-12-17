<?php

declare(strict_types=1);

namespace App\Game\Domain\Event;

use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\LootOutcome;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Item\Item;
use App\Game\Domain\Turn\TurnState;
use App\Game\Domain\DomainEvent;
use App\Game\Domain\GameId;
use App\Game\Domain\Hero\Health;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Version;

final readonly class CombatResolved extends DomainEvent
{
    public function __construct(
        GameId $gameId,
        Version $version,
        public PlayerId $playerId,
        public CombatResult $result,
        public Health $heroHealth,
        public TurnState $turnState,
        public ?Position $newPosition = null,
        public ?Item $loot = null,
        public LootOutcome $lootOutcome = LootOutcome::None
    ) { parent::__construct($gameId, $version); }
}
