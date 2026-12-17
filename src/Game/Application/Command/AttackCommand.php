<?php

declare(strict_types=1);

namespace App\Game\Application\Command;

use App\Game\Domain\Turn\TurnAction;
use App\Game\Domain\Turn\TurnState;
use Override;

readonly final class AttackCommand extends ActionCommand
{
    public const ACCEPTED_STATES = [TurnState::AwaitingAttack];

    #[Override]
    public function name(): string
    {
        return 'attack';
    }

    #[Override]
    public function action(): TurnAction
    {
        return TurnAction::Attack;
    }
}
