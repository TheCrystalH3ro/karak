<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Events\PlayerMovedEvent;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class PublishPlayerMovedHandler extends EventPublisher
{
    public function __invoke(PlayerMovedEvent $event) : void
    {
        $this->publish($event);
    }
}
