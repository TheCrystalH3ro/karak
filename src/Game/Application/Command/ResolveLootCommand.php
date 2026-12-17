<?php

declare(strict_types=1);

namespace App\Game\Application\Command;

use App\Game\Domain\Inventory\InventorySlot;
use App\Game\Domain\Turn\TurnAction;
use App\Game\Domain\Turn\TurnState;
use Override;

readonly final class ResolveLootCommand extends ActionCommand
{
    public const ACCEPTED_STATES = [TurnState::AwaitingLootChoice];

    public function __construct(string $commandId, int $sessionId, int $userId, public bool $keepNew, public ?InventorySlot $discard = null)
    {
        return parent::__construct($commandId, $sessionId, $userId);
    }

    #[Override]
    public function name(): string
    {
        return 'resolve_loot';
    }

    #[Override]
    public function action(): TurnAction
    {
        return TurnAction::ResolveLoot;
    }
}
