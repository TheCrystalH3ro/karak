<?php

declare(strict_types=1);

namespace App\Game\Application\Handler;

use App\Game\Application\Command\PickupItemCommand;
use App\Game\Application\CommandOutcome;
use App\Game\Application\GameCommandRunner;
use App\Game\Domain\Game;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class PickupItemHandler
{
    public function __construct(
        private readonly GameCommandRunner $runner
    ) {}

    public function __invoke(PickupItemCommand $command): CommandOutcome
    {
        return $this->runner->run($command, fn (Game $game) => $game->pickUp($command->playerId(), $command->discard));
    }
}
