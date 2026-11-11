<?php

declare(strict_types=1);

namespace App\Events;

use App\Common\Position;
use App\Enums\CombatResult;
use Override;

class CombatResultEvent extends GameEvent
{
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $userId,
        public readonly CombatResult $result,
        public readonly int $heroHealth,
        public readonly ?Position $newPosition = null
    ) {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function getEventType(): string
    {
        return 'CombatResult';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'userId' => $this->userId,
            'result' => $this->result->toString(),
            'heroHealth' => $this->heroHealth,
            'newPosition' => $this->newPosition?->toArray()
        ];
    }
}
