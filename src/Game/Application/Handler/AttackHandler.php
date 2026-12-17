<?php

declare(strict_types=1);

namespace App\Game\Application\Handler;

use App\Game\Application\Command\AttackCommand;
use App\Game\Application\CommandOutcome;
use App\Game\Application\GameCommandRunner;
use App\Game\Domain\Combat\Dice;
use App\Game\Domain\Game;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class AttackHandler
{
    public function __construct(
        private readonly GameCommandRunner $runner,
        private readonly Dice $dice
    ) {}

    public function __invoke(AttackCommand $command): CommandOutcome
    {
        return $this->runner->run($command, fn (Game $game) => $game->attack($command->playerId(), $this->dice));
    }
}
