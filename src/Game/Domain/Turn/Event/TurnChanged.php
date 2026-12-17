<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn\Event;

use App\Game\Domain\DomainEvent;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Domain\Version;

final readonly class TurnChanged extends DomainEvent
{
    public function __construct(
        GameId $gameId,
        Version $version,
        public PlayerId $active,
        public TurnState $turnState,
        public int $movesRemaining,
        public int $turnNumber
    )
    {
        return parent::__construct($gameId, $version);
    }
}
