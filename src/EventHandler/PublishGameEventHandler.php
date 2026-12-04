<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Events\GameEvent;
use App\Mercure\GameSessionTopicResolver;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(fromTransport: 'realtime')]
final class PublishGameEventHandler
{
    public function __construct(
        private readonly HubInterface $hub,
        private readonly GameSessionTopicResolver $topics,
        private readonly LoggerInterface $logger,
    )
    {
    }

    public function __invoke(GameEvent $event): void
    {
        $userId = $event->getTargetUserId();

        $topic = $userId === null ? $this->topics->resolve($event->sessionId) : $this->topics->resolveForUser($event->sessionId, $userId);

        $version = $event->getVersion();

        $this->logger->info(sprintf(
            "[Session %d] : Publikácia eventu pre topic %s, verzia %d",
            $event->sessionId,
            $topic,
            $version
        ));

        $this->hub->publish(new Update(
            $topic,
            json_encode($event->toPayload(), JSON_THROW_ON_ERROR),
            private: true,
            id: $version === null ? null : sprintf('urn:karak:%d:%d', $event->sessionId, $version),
        ));
    }
}
