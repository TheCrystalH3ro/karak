<?php

declare(strict_types=1);

namespace App\Events;

use App\Common\Position;
use App\Enums\CombatResult;
use Override;

class CombatResultEvent implements SerializableEvent
{
    public function __construct(
        public readonly int $userId,
        public readonly int $sessionId,
        public readonly CombatResult $result,
        public readonly ?Position $newPosition = null
    ) {
    }

    #[Override]
    public function toPayload(): array
    {
        return [
            'userId' => $this->userId,
            'sessionId' => $this->sessionId,
            'result' => $this->result->toString(),
            'newPosition' => $this->newPosition?->toArray()
        ];
    }
}
