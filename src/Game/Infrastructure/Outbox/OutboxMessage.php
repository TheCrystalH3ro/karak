<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use App\Game\Application\Event\GameEvent;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OutboxMessageRepository::class)]
#[ORM\Table(name: 'outbox_messages')]
#[ORM\Index(name: 'idx_outbox_pending', columns: ['published_at', 'failed_at', 'id'])]
#[ORM\UniqueConstraint(name: 'uniq_outbox_event_id', columns: ['event_id'])]
#[ORM\UniqueConstraint(name: 'uniq_outbox_session_version', columns: ['session_id', 'version'])]
class OutboxMessage
{
    #[ORM\Id()]
    #[ORM\GeneratedValue()]
    #[ORM\Column(type: 'bigint')]
    private ?string $id = null;

    #[ORM\Column(length: 36)]
    private string $eventId;

    #[ORM\Column()]
    private int $sessionId;

    #[ORM\Column(nullable: true)]
    private ?int $version;

    #[ORM\Column(length: 64)]
    private string $eventType;

    #[ORM\Column(type: 'text')]
    private string $body;

    #[ORM\Column()]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column()]
    private int $attempts = 0;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $failedAt = null;

    public function __construct(GameEvent $event, string $body, \DateTimeImmutable $now)
    {
        $this->eventId = $event->eventId;
        $this->sessionId = $event->sessionId;
        $this->version = $event->version();
        $this->eventType = $event->eventType();
        $this->body = $body;
        $this->createdAt = $now;
    }

    public function getId() : ?string
    {
        return $this->id;
    }

    public function getSessionId(): int
    {
        return $this->sessionId;
    }

    public function getVersion(): ?int
    {
        return $this->version;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function isFailed() : bool
    {
        return $this->failedAt !== null;
    }

    public function markPublished(\DateTimeImmutable $now): void
    {
        $this->publishedAt = $now;
    }

    public function recordFailure(string $error, int $maxAttempts, \DateTimeImmutable $now): void
    {
        $this->attempts++;
        $this->lastError = mb_substr($error, 0, 1000);

        if ($this->attempts >= $maxAttempts)
            $this->failedAt = $now;
    }
}
