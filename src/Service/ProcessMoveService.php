<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Events\PlayerMovedEvent;
use App\Exceptions\InvalidMovementException;
use App\Game\ActionResult;
use App\Game\ActionResults\MoveResult;
use App\Message\Command\ActionCommand;
use App\Message\Command\MoveCommand;
use Override;


final class ProcessMoveService extends AbstractGameActionService
{
    #[Override]
    protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, HeroRecord $heroRecord): ?ActionResult
    {
        if (!$command instanceof MoveCommand)
            return null;

        if ($gameSession->isInCombat())
            return null;

        $hero = $heroRecord->toHero();

        try {
            $moveResult = $dungeonService->movePlayer($hero, $command->direction);
        } catch (InvalidMovementException $e) {
            return null;
        }

        $heroRecord->updateFromHero($hero);

        if ($moveResult->startedCombat) {
            $gameSession->enterCombat($moveResult->from);
        }

        $gameSession->consumeMove();

        $this->updateDungeon($gameSession, $dungeonService);

        return $moveResult;
    }

    #[Override]
    protected function dispatchEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession, HeroRecord $heroRecord): void
    {
        /** @var MoveResult $result */
        $this->bus->dispatch(new PlayerMovedEvent(
                userId: $command->userId,
                sessionId: $command->sessionId,
                from: $result->from,
                to: $result->to,
                tilePlaced: $result->tilePlaced,
                tokenPlaced: $result->tokenPlaced
            )
        );
    }
}
