<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Common\Position;
use App\Entity\DungeonTile;
use App\Entity\Models\User;
use App\Entity\Token;
use App\Events\PlayerMovedEvent;
use App\Repository\UserRepositoryInterface;
use App\Shared\Infrastructure\Inbox\IdempotentConsumer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class LogPlayerMovedListener
{
    public function __construct(
        private readonly IdempotentConsumer $inbox,
        private readonly LoggerInterface $logger,
        private readonly UserRepositoryInterface $userRepository,
    ) {
    }

    public function __invoke(PlayerMovedEvent $event)
    {
        $this->inbox->once('log.moves', $event->eventId, function () use ($event): void
        {
            $user = $this->userRepository->get($event->userId);

            if ($user === null)
                return;

            $this->log($event->sessionId, $user, $event->from, $event->to, $event->tilePlaced, $event->tokenPlaced);
        });
    }

    private function log(int $sessionId, User $user, Position $from, Position $to, ?DungeonTile $tilePlaced, ?Token $tokenPlaced)
    {
        $additionalInfo = "";

        if ($tilePlaced != null)
        {
            $additionalInfo = " Počas ťahu objavil dlaždicu typu : " . $tilePlaced->getTypeName();

            if ($tokenPlaced != null)
                $additionalInfo .= " a token typu : " . $tokenPlaced->getTypeName();
        }

        $this->logger->info(sprintf(
            "[Session %d] : Hráč %s sa pohol z pozicie %s na poziciu %s.%s",
            $sessionId,
            $user->getUsername(),
            $from,
            $to,
            $additionalInfo
        ));
    }
}
