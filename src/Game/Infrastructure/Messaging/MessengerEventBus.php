<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging;

use App\Game\Application\Event\GameEvent;
use App\Game\Application\Port\EventBus;
use LogicException;
use Override;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\SentStamp;

final class MessengerEventBus implements EventBus
{
    public function __construct(
        private readonly MessageBusInterface $bus
    ) {}

    #[Override]
    public function dispatch(GameEvent $event): void
    {
        $envelope = $this->bus->dispatch($event);

        if ($envelope->all(SentStamp::class) === [])
            throw new LogicException(sprintf('%s nie je routovaný na žiadny transport (messenger.yaml).', $event::class));
    }
}
