<?php

declare(strict_types=1);

namespace App\Game\Domain\Event;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\Token;
use App\Game\Domain\DomainEvent;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Domain\Version;

final readonly class PlayerMoved extends DomainEvent
{
    public function __construct(
        GameId $gameId,
        Version $version,
        public PlayerId $playerId,
        public Position $from,
        public Position $to,
        public TurnState $turnState,
        public int $movesRemaining,
        public ?Tile $tilePlaced = null,
        public ?Token $tokenPlaced = null,
    ) { parent::__construct($gameId, $version); }
}
