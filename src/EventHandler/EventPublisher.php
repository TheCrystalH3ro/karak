<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Events\SerializableEvent;
use App\Mercure\GameSessionTopicResolver;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

abstract class EventPublisher
{
    public function __construct(
        private readonly HubInterface $hub,
        private readonly GameSessionTopicResolver $topicResolver
    ) {
    }

    protected function publish(SerializableEvent $event) : void
    {
        $update = new Update(
            $this->topicResolver->resolve($event->sessionId),
            json_encode($event->toPayload())
        );

        $this->hub->publish($update);
    }
}
