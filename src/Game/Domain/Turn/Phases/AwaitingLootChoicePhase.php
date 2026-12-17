<?php

declare(strict_types=1);

namespace App\Game\Domain\Turn\Phases;

use App\Game\Domain\Item\Item;
use App\Game\Domain\Turn\TurnPhase;
use App\Game\Domain\Turn\TurnState;
use Override;

final readonly class AwaitingLootChoicePhase extends TurnPhase
{
    public function __construct(public Item $pending) {}

    #[Override]
    public function state(): TurnState
    {
        return TurnState::AwaitingLootChoice;
    }
}
