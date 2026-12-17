<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn\Phases;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Turn\TurnPhase;
use App\Game\Domain\Turn\TurnState;
use Override;

final readonly class AwaitingAttackPhase extends TurnPhase
{
    public function __construct(public Position $retreatTo) {}

    #[Override]
    public function state(): TurnState
    {
        return TurnState::AwaitingAttack;
    }
}
