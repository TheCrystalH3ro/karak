<?php

declare(strict_types=1);

namespace App\Game\Application\Port;

use App\Game\Application\Subscription;
use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;

interface GameSubscriptions
{
    public function grantTo(GameId $game, PlayerId $player): Subscription;
}
