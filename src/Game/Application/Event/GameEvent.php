<?php

declare(strict_types=1);

namespace App\Game\Application\Event;

use LogicException;
use Symfony\Component\Uid\Uuid;

abstract class GameEvent
{
    public readonly string $eventId;

    private ?int $version = null;

    public function __construct(
        public readonly int $sessionId,
        public readonly string $commandId
    )
    {
        $this->eventId = Uuid::v4()->toRfc4122();
    }

    abstract public function eventType(): string;

    abstract protected function payload(): array;

    public function targetUserId(): ?int
    {
        return null;
    }

    public function version(): ?int
    {
        return $this->version;
    }

    public function stamp(int $version): void
    {
        if ($this->version !== null)
            throw new LogicException('Event už má pridelenú verziu');

        $this->version = $version;
    }

    final public function toPayload(): array
    {
        $payload = [
            'eventType' => $this->eventType(),
            'sessionId' => $this->sessionId,
            'commandId' => $this->commandId
        ];

        if ($this->version !== null)
            $payload['version'] = $this->version;

        return $payload + $this->payload();
    }
}
