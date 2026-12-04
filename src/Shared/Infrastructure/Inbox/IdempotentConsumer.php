<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Inbox;

use App\Shared\Domain\Clock;
use Doctrine\ORM\EntityManagerInterface;

final class IdempotentConsumer
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Clock $clock
    ) {}

    public function once(string $consumer, string $eventId, callable $work): bool
    {
        return $this->em->wrapInTransaction(function () use ($consumer, $eventId, $work): bool
        {
            $seen = $this->em->getRepository(ProcessedMessage::class)
                ->findOneBy(['consumer' => $consumer, 'eventId' => $eventId]);

            if ($seen !== null)
                return false;

            $work();
            $this->em->persist(new ProcessedMessage($consumer, $eventId, $this->clock->now()));

            return true;
        });
    }
}
