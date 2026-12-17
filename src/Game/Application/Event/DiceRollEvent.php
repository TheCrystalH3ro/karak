<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use Override;

class DiceRollEvent extends GameEvent
{
    /**
     * @param array<int, int> $rolls
     */
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $userId,
        public readonly array $rolls
    ) {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function eventType(): string
    {
        return 'DiceRoll';
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'userId' => $this->userId,
            'rolls' => $this->rolls
        ];
    }
}
