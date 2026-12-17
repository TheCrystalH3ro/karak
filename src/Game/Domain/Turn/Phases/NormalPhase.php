<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn\Phases;

use App\Game\Domain\Turn\TurnPhase;
use App\Game\Domain\Turn\TurnState;
use Override;

final readonly class NormalPhase extends TurnPhase
{
    #[Override]
    public function state(): TurnState
    {
        return TurnState::Normal;
    }
}
