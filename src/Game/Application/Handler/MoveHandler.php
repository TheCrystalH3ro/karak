<?php

declare(strict_types=1);

namespace App\Game\Application\Handler;

use App\Game\Application\Command\MoveCommand;
use App\Game\Application\CommandOutcome;
use App\Game\Application\GameCommandRunner;
use App\Game\Domain\Dungeon\TileDeck;
use App\Game\Domain\Dungeon\TokenBag;
use App\Game\Domain\Game;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class MoveHandler
{
    public function __construct(
        private readonly GameCommandRunner $runner,
        private readonly TileDeck $tiles,
        private readonly TokenBag $tokens
    ) {
    }

    public function __invoke(MoveCommand $command): CommandOutcome
    {
        return $this->runner->run($command, fn (Game $game) => $game->move($command->playerId(), $command->direction, $this->tiles, $this->tokens));
    }
}
