<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Events\PlayerMovedEvent;
use App\Mercure\GameSessionTopicResolver;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class PublishPlayerMovedHandler
{
    public function __construct(
        private readonly HubInterface $hub,
        private readonly GameSessionTopicResolver $topicResolver
    ) {
    }

    public function __invoke(PlayerMovedEvent $event)
    {
        $update = new Update(
            $this->topicResolver->resolve($event->sessionId),
            json_encode($event->toPayload())
        );

        $this->hub->publish($update);
    }
}
