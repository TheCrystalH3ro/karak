<?php

declare(strict_types=1);

namespace App\Game\Application\Handler;

use App\Game\Application\Command\ResolveLootCommand;
use App\Game\Application\CommandOutcome;
use App\Game\Application\GameCommandRunner;
use App\Game\Domain\Game;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class ResolveLootHandler
{
    public function __construct(
        private readonly GameCommandRunner $runner
    ) {}

    public function __invoke(ResolveLootCommand $command): CommandOutcome
    {
        return $this->runner->run($command, fn (Game $game) => $game->resolveLoot($command->playerId(), $command->keepNew, $command->discard));
    }
}
