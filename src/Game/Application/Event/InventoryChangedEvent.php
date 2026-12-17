<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use Override;

final class InventoryChangedEvent extends GameEvent
{
    public function __construct(int $sessionId, string $commandId, public readonly int $userId, public readonly array $view)
    {
        return parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function eventType(): string
    {
        return 'InventoryChanged';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'userId' => $this->userId,
            'inventory' => $this->view['inventory'],
            'treasure' => $this->view['treasure']
        ];
    }
}
