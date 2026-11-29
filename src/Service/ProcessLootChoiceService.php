<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\GameSession;
use App\Entity\Hero;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Exceptions\InvalidDiscardException;
use App\Exceptions\InventoryFullException;
use App\Message\Command\ActionCommand;
use App\Game\ActionResult;
use App\Game\ActionResults\InventoryActionResult;
use App\Game\Rejection;
use App\Message\Command\ResolveLootCommand;
use Override;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class ProcessLootChoiceService extends AbstractInventoryActionService
{
    public const ACCEPTED_STATES = [TurnState::AwaitingLootChoice];

    #[Override]
    protected function acceptedStates(): array
    {
        return self::ACCEPTED_STATES;
    }

    #[Override]
    protected function handle(ActionCommand $command, DungeonService $dungeonService, GameSession $gameSession, Hero $hero): ActionResult|Rejection
    {
        if (!$command instanceof ResolveLootCommand)
            throw new UnrecoverableMessageHandlingException(self::class . ' očakáva ResolveLootCommand.');

        $state = $gameSession->getPendingItemState();

        if ($state === null)
        {
            $this->logger->error('GameSession {id} čaká na voľbu lootu bez pendingItem.', ['id' => $gameSession->getId()]);
            return new Rejection(RejectionReason::NotAwaitingLootChoice);
        }

        $pending = $this->itemSerializer->deserialize($state);
        $position = $hero->getPosition();
        $left = $pending;

        if ($command->keepNew)
        {
            try {
                $left = $hero->getInventory()->acquire($pending, $command->discard);
            } catch (InventoryFullException) {
                return new Rejection(RejectionReason::InventoryFull);
            } catch (InvalidDiscardException) {
                return new Rejection(RejectionReason::InvalidDiscard);
            }
        }

        if ($left === null)
            $dungeonService->clearToken($position);
        else
            $dungeonService->dropItem($position, $left);

        $gameSession->endTurnNow();
        $this->updateDungeon($gameSession, $dungeonService);

        return new InventoryActionResult($position, $dungeonService->tokenAt($position));
    }
}
