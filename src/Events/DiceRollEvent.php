<?php

declare(strict_types=1);

namespace App\Events;

use Override;

class DiceRollEvent implements SerializableEvent
{
    /**
     * @param array<int, int> $rolls
     */
    public function __construct(
        public readonly int $userId,
        public readonly int $sessionId,
        public readonly array $rolls
    ) {
    }

    #[Override]
    public function toPayload(): array
    {
        return [
            'userId' => $this->userId,
            'sessionId' => $this->sessionId,
            'rolls' => $this->rolls
        ];
    }
}
