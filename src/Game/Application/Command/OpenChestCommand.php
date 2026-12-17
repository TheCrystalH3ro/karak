<?php

declare(strict_types=1);

namespace App\Game\Application\Command;

use App\Game\Domain\Turn\TurnAction;
use App\Game\Domain\Turn\TurnState;
use Override;

readonly final class OpenChestCommand extends ActionCommand
{
    public const ACCEPTED_STATES = [TurnState::Normal];

    #[Override]
    public function name(): string
    {
        return 'open_chest';
    }

    #[Override]
    public function action(): TurnAction
    {
        return TurnAction::OpenChest;
    }
}
