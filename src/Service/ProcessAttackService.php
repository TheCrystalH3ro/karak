<?php

declare(strict_types=1);

namespace App\Service;

use App\Common\Position;
use App\Entity\Hero;
use App\Message\Command\ActionCommand;
use App\Entity\Models\GameSession;
use App\Enums\CombatResult;
use App\Enums\LootOutcome;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Events\CombatResultEvent;
use App\Events\DiceRollEvent;
use App\Events\InventoryChangedEvent;
use App\Events\TokenChangedEvent;
use App\Exceptions\InvalidTokenException;
use App\Game\ActionResult;
use App\Game\ActionResults\AttackResult;
use App\Game\Rejection;
use App\Message\Command\AttackCommand;
use App\ReadModel\InventoryView;
use LogicException;
use Override;

final class ProcessAttackService extends AbstractGameActionService
{
    public const ACCEPTED_STATES = [TurnState::AwaitingAttack];

    #[Override]
    protected function acceptedStates(): array
    {
        return self::ACCEPTED_STATES;
    }

    #[Override]
    protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, Hero $hero): ActionResult|Rejection
    {
        if (!$command instanceof AttackCommand)
            throw new LogicException(self::class . ' očakáva AttackCommand.');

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
        } catch (InvalidTokenException)
        {
            $this->logger->error('GameSession {sessionId}: čaká na útok, ale na pozícii hrdinu nie je monštrum.', [
                'sessionId' => $gameSession->getId()
            ]);

            return new Rejection(RejectionReason::NotAwaitingAttack);
        }

        $this->resolveLoot($result, $gameSession, $hero);

        $this->updateDungeon($gameSession, $dungeonService);

        return $result;
    }

    private function resolveLoot(AttackResult $result, GameSession $gameSession, Hero $hero)
    {
        if ($result->drop === null)
        {
            $gameSession->endTurnNow();
            return;
        }

        if ($hero->getInventory()->hasSpaceFor($result->drop))
        {
            $hero->getInventory()->add($result->drop);
            $result->loot = LootOutcome::Added;
            $gameSession->endTurnNow();
            return;
        }

        $result->loot = LootOutcome::ChoiceRequired;
        $gameSession->enterLootChoice($result->drop);
    }

    #[Override]
    protected function buildEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession, Hero $hero): array
    {
        /** @var AttackResult $result */
        $events = [
            new DiceRollEvent(
                sessionId: $command->sessionId,
                commandId: $command->commandId,
                userId: $command->userId,
                rolls: $result->rolls
            ),
            new CombatResultEvent(
                sessionId: $command->sessionId,
                commandId: $command->commandId,
                userId: $command->userId,
                result: $result->result,
                heroHealth: $hero->getHealth(),
                turnState: $gameSession->getTurnState(),
                newPosition: $result->newPosition,
                loot: $result->drop,
                lootOutcome: $result->loot
            )
        ];

        if ($result->result === CombatResult::VICTORY)
            $events[] = new TokenChangedEvent($command->sessionId, $command->commandId, $hero->getPosition(), null);

        if ($result->loot === LootOutcome::Added)
            $events[] = new InventoryChangedEvent($command->sessionId, $command->commandId, $command->userId, InventoryView::of($hero->getInventory()));

        return $events;
    }
}
