<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Outbox;

use App\Game\Application\Event\GameEvent;
use App\Game\Application\Port\EventOutbox;
use App\Shared\Domain\Clock;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineEventOutbox implements EventOutbox
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OutboxEventSerializer $serializer,
        private readonly Clock $clock
    ) {}

    public function append(GameEvent $event): void
    {
        $this->em->persist(new OutboxMessage($event, $this->serializer->serialize($event), $this->clock->now()));
    }
}
