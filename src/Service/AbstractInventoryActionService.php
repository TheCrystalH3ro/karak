<?php

declare(strict_types=1);

namespace App\Service;

use App\Message\Command\ActionCommand;
use App\Game\ActionResult;
use App\Entity\Models\GameSession;
use App\Entity\Hero;
use App\Events\InventoryChangedEvent;
use App\Events\TokenChangedEvent;
use App\Game\ActionResults\InventoryActionResult;
use App\ReadModel\InventoryView;
use Override;

abstract class AbstractInventoryActionService extends AbstractGameActionService
{
    #[Override]
    protected function buildEvents(ActionCommand $command, ActionResult $result, GameSession $gameSession, Hero $hero): array
    {
        /** @var InventoryActionResult $result */
        return [
            new InventoryChangedEvent(
                $command->sessionId,
                $command->commandId,
                $command->userId,
                InventoryView::of($hero->getInventory())
            ),
            new TokenChangedEvent($command->sessionId, $command->commandId, $result->position, $result->tokenNow)
        ];
    }
}
