<?php

declare(strict_types=1);

namespace App\Game\Application;

use App\Game\Application\Command\ActionCommand;
use App\Game\Application\Exceptions\CommandNotAllowed;
use App\Game\Application\Exceptions\NotInGame;
use App\Game\Application\Port\CommandBus;
use App\Game\Application\Port\GameAccess;
use App\Game\Application\Port\ProcessedCommands;
use App\Game\Domain\Turn\TurnRules;

final class CommandSubmission
{
    public function __construct(
        private readonly GameAccess $access,
        private readonly ProcessedCommands $processed,
        private readonly CommandBus $bus
    )
    {}

    /**
     * @throws NotInGame
     * @throws CommandNotAllowed
     */
    public function submit(ActionCommand $command): void
    {
        $turn = $this->access->turnFor($command->gameId(), $command->playerId()) ?? throw new NotInGame();

        if ($this->processed->has($command->commandId))
            return;

        $reason = TurnRules::check($turn->status, $turn->active, $turn->state, $command->playerId(), $command->action());

        if ($reason !== null)
            throw new CommandNotAllowed($reason);

        $this->bus->dispatch($command);
    }
}
