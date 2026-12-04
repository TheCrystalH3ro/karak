<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Inbox;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'processed_messages')]
#[ORM\UniqueConstraint(name: 'uniq_consumer_event', columns: ['consumer', 'event_id'])]
class ProcessedMessage
{
    #[ORM\Id()]
    #[ORM\GeneratedValue()]
    #[ORM\Column()]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 64)] private string $consumer,
        #[ORM\Column(length: 36)] private string $eventId,
        #[ORM\Column] private \DateTimeImmutable $processedAt
    ) {}
}
