<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\RejectionReason;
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
    public function getEventType(): string
    {
        return 'CommandRejected';
    }

    #[Override]
    public function getTargetUserId(): ?int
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
