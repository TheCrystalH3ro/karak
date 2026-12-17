<?php

declare(strict_types=1);

namespace App\Game\Application;

use App\Game\Domain\GameStatus;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;

final readonly class TurnView
{
    public function __construct(
        public GameStatus $status,
        public PlayerId $active,
        public TurnState $state
    ) {}
}
