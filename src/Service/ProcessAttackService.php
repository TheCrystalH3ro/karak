<?php

declare(strict_types=1);

namespace App\Service;

use App\Common\Position;
use App\Entity\Hero;
use App\Message\Command\ActionCommand;
use App\Entity\Models\GameSession;
use App\Events\CombatResultEvent;
use App\Events\DiceRollEvent;
use App\Exceptions\InvalidTokenException;
use App\Game\ActionResult;
use App\Game\ActionResults\AttackResult;
use App\Message\Command\AttackCommand;
use Override;

final class ProcessAttackService extends AbstractGameActionService
{
    #[Override]
    protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, Hero $hero): ?ActionResult
    {
        if (!$command instanceof AttackCommand)
            return null;

        if (!$gameSession->isInCombat())
            return null;

        $retreatPosition = $gameSession->getRetreatPosition();

        if ($retreatPosition == null)
        {
            $this->logger->error(
                'GameSession {sessionId} bola v boji bez retreat pozície. Používa sa fallback (0,0)',
                ['sessionId' => $gameSession->getId()]
            );

            $retreatPosition = new Position(0, 0);
        }

        try {
            $result = $dungeonService->playerAttack($hero, $retreatPosition);
        } catch (InvalidTokenException $e)
        {
            return null;
        }

        $gameSession->endTurnNow();

        $this->updateDungeon($gameSession, $dungeonService);

        return $result;
    }

    #[Override]
    protected function dispatchEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession): void
    {
        /** @var AttackResult $result */
        $this->bus->dispatch(new DiceRollEvent(
            userId: $command->userId,
            sessionId: $command->sessionId,
            rolls: $result->rolls
        ));

        $this->bus->dispatch(new CombatResultEvent(
            userId: $command->userId,
            sessionId: $command->sessionId,
            result: $result->result,
            newPosition: $result->newPosition
        ));
    }
}
