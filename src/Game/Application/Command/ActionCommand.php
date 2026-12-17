<?php

declare(strict_types=1);

namespace App\Game\Application\Command;

use App\Game\Domain\GameId;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnAction;

readonly abstract class ActionCommand
{
    public function __construct(
        public string $commandId,
        public int $sessionId,
        public int $userId
    ) {
    }

    abstract public function name(): string;

    abstract public function action(): TurnAction;

    public function gameId(): GameId
    {
        return new GameId($this->sessionId);
    }

    public function playerId(): PlayerId
    {
        return new PlayerId($this->userId);
    }
}
