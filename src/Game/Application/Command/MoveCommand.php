<?php

declare(strict_types=1);

namespace App\Game\Application\Command;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Turn\TurnAction;
use App\Game\Domain\Turn\TurnState;
use Override;

readonly final class MoveCommand extends ActionCommand
{
    public const ACCEPTED_STATES = [TurnState::Normal];

    public function __construct(
        string $commandId,
        int $sessionId,
        int $userId,
        public Direction $direction
    ) {
        parent::__construct($commandId, $sessionId, $userId);
    }

    #[Override]
    public function name(): string
    {
        return 'move';
    }

    #[Override]
    public function action(): TurnAction
    {
        return TurnAction::Move;
    }
}
