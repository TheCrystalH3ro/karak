<?php

declare(strict_types=1);

namespace App\Game\Infrastructure\Messaging;

use App\Game\Application\Command\ActionCommand;
use App\Game\Application\Port\CommandBus;
use Override;
use Symfony\Component\Messenger\MessageBusInterface;

final class MessengerCommandBus implements CommandBus
{
    public function __construct(
        private readonly MessageBusInterface $bus
    ) {}

    #[Override]
    public function dispatch(ActionCommand $command): void
    {
        $this->bus->dispatch($command);
    }
}
