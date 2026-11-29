<?php

declare(strict_types=1);

namespace App\Events;

use Override;

final class InventoryChangedEvent extends GameEvent
{
    public function __construct(int $sessionId, string $commandId, public readonly int $userId, public readonly array $view)
    {
        return parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function getEventType(): string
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
