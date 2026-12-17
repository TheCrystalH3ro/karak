<?php

declare(strict_types=1);

namespace App\Game\Application\Query;

use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;

final readonly class GetGameState
{
    public function __construct(
        public GameId $game,
        public PlayerId $viewer
    ) {}
}
