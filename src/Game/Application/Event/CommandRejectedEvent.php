<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use App\Game\Domain\RejectionReason;
use Override;

final class CommandRejectedEvent extends GameEvent
{
    public function __construct(
        int $sessionId,
        string $commandId,
        public readonly int $userId,
        public readonly string $command,
        public readonly RejectionReason $reason
    )
    {
        parent::__construct($sessionId, $commandId);
    }

    #[Override]
    public function eventType(): string
    {
        return 'CommandRejected';
    }

    #[Override]
    public function targetUserId(): ?int
    {
        return $this->userId;
    }

    #[Override]
    protected function payload(): array
    {
        return [
            'userId' => $this->userId,
            'command' => $this->command,
            'reason' => $this->reason->value
        ];
    }
}
