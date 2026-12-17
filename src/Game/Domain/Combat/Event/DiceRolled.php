<?php

declare(strict_types=1);

namespace App\Game\Domain\Combat\Event;

use App\Game\Domain\Combat\DiceRolls;
use App\Game\Domain\DomainEvent;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Version;

final readonly class DiceRolled extends DomainEvent
{
    public function __construct(
        GameId $gameId,
        Version $version,
        public PlayerId $playerId,
        public DiceRolls $rolls
    ) { parent::__construct($gameId, $version); }
}
