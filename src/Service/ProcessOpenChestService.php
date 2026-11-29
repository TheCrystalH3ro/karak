<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Models\GameSession;
use App\Entity\Hero;
use App\Entity\Items\Treasure;
use App\Entity\Tokens\TreasureToken;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Exceptions\MissingKeyException;
use App\Message\Command\ActionCommand;
use App\Game\ActionResult;
use App\Game\ActionResults\InventoryActionResult;
use App\Game\Rejection;
use App\Message\Command\OpenChestCommand;
use Override;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class ProcessOpenChestService extends AbstractInventoryActionService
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
        if (!$command instanceof OpenChestCommand)
            throw new UnrecoverableMessageHandlingException(self::class . ' očakáva OpenChestCommand.');

        $position = $hero->getPosition();
        $token = $dungeonService->tokenAt($position);

        if (!$token instanceof TreasureToken)
            return new Rejection(RejectionReason::NoChest);

        try {
            $hero->getInventory()->openChest(new Treasure($token->getValue()));
        } catch (MissingKeyException) {
            return new Rejection(RejectionReason::NoKey);
        }

        $dungeonService->clearToken($position);
        $gameSession->endTurnNow();
        $this->updateDungeon($gameSession, $dungeonService);

        return new InventoryActionResult($position, null);
    }
}
