<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Hero;
use App\Entity\Models\GameSession;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Events\PlayerMovedEvent;
use App\Exceptions\InvalidMovementException;
use App\Game\ActionResult;
use App\Game\ActionResults\MoveResult;
use App\Game\Rejection;
use App\Message\Command\ActionCommand;
use App\Message\Command\MoveCommand;
use LogicException;
use Override;


final class ProcessMoveService extends AbstractGameActionService
{
    public const ACCEPTED_STATES = [TurnState::Normal];

    #[Override]
    protected function acceptedStates(): array
    {
        return self::ACCEPTED_STATES;
    }

    #[Override]
    protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, Hero $hero): ActionResult|Rejection
    {
        if (!$command instanceof MoveCommand)
            throw new LogicException(self::class . ' očakáva MoveCommand.');

        try {
            $moveResult = $dungeonService->movePlayer($hero, $command->direction);
        } catch (InvalidMovementException $e) {
            return new Rejection(RejectionReason::MovementBlocked);
        }

        if ($moveResult->startedCombat) {
            $gameSession->enterCombat($moveResult->from);
        }

        $gameSession->consumeMove();

        $this->updateDungeon($gameSession, $dungeonService);

        return $moveResult;
    }

    #[Override]
    protected function buildEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession, Hero $hero): array
    {
        /** @var MoveResult $result */
        return [
            new PlayerMovedEvent(
                sessionId: $command->sessionId,
                commandId: $command->commandId,
                userId: $command->userId,
                from: $result->from,
                to: $result->to,
                turnState: $gameSession->getTurnState(),
                movesRemaining: $gameSession->getMovesRemaining(),
                tilePlaced: $result->tilePlaced,
                tokenPlaced: $result->tokenPlaced
            )
        ];
    }
}
