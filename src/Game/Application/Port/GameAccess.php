<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

use App\Game\Application\TurnView;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;

interface GameAccess
{
    public function turnFor(GameId $game, PlayerId $player): ?TurnView;

    public function isPlayer(GameId $game, PlayerId $player): bool;
}
