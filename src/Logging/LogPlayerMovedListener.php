<?php

declare(strict_types=1);

namespace App\Logging;

use App\Game\Application\Event\PlayerMovedEvent;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tile;
use App\Game\Domain\Dungeon\Token;
use App\Identity\User;
use App\Identity\UserRepository;
use App\Shared\Infrastructure\Inbox\IdempotentConsumer;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler()]
final class LogPlayerMovedListener
{
    public function __construct(
        private readonly IdempotentConsumer $inbox,
        private readonly LoggerInterface $logger,
        private readonly UserRepository $userRepository,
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

    private function log(int $sessionId, User $user, Position $from, Position $to, ?Tile $tilePlaced, ?Token $tokenPlaced)
    {
        $additionalInfo = "";

        if ($tilePlaced != null)
        {
            $additionalInfo = " Počas ťahu objavil dlaždicu typu : " . $tilePlaced->typeName();

            if ($tokenPlaced != null)
                $additionalInfo .= " a token typu : " . $tokenPlaced->typeName();
        }

        $this->logger->info(sprintf(
            "[Session %d] : Hráč %s sa pohol z pozicie %s na poziciu %s.%s",
            $sessionId,
            $user->username(),
            $from,
            $to,
            $additionalInfo
        ));
    }
}
