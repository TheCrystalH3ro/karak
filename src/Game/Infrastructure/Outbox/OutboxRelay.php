<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use App\Game\Application\Port\EventBus;
use App\Game\Infrastructure\Persistence\UnitOfWorkInterface;
use App\Shared\Domain\Clock;
use Psr\Log\LoggerInterface;

final class OutboxRelay
{
    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly OutboxMessageRepository $messages,
        private readonly EventBus $bus,
        private readonly OutboxEventSerializer $serializer,
        private readonly UnitOfWorkInterface $unitOfWork,
        private readonly Clock $clock,
        private readonly LoggerInterface $logger
    ) {}

    public function publishPending(int $limit = 100): int
    {
        $published = 0;
        $blockedSessions = [];

        foreach ($this->messages->findPending($limit) as $message)
        {
            if (isset($blockedSessions[$message->getSessionId()]))
                continue;

            try
            {
                $event = $this->serializer->deserialize($message->getBody());
                $this->bus->dispatch($event);
            } catch (\Throwable $e)
            {
                $message->recordFailure($e->getMessage(), self::MAX_ATTEMPTS, $this->clock->now());
                $this->unitOfWork->commit();

                $this->logger->error('Outbox správa {id} sa nepodarila publikovať (pokus {attempts}).', [
                    'id' => $message->getId(),
                    'attempts' => $message->getAttempts()
                ]);

                if (!$message->isFailed())
                    $blockedSessions[$message->getSessionId()] = true;

                continue;
            }

            $message->markPublished($this->clock->now());
            $this->unitOfWork->commit();
            $published++;
        }

        return $published;
    }
}
