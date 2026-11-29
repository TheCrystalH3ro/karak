<?php

declare(strict_types=1);

namespace App\Message\Command;

use App\Game\ItemSlot;
use Override;

readonly final class PickupItemCommand extends ActionCommand
{
    public function __construct(string $commandId, int $sessionId, int $userId, public ?ItemSlot $discard = null)
    {
        return parent::__construct($commandId, $sessionId, $userId);
    }

    #[Override]
    public function name(): string
    {
        return 'pickup';
    }
}
