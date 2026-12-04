<?php

declare(strict_types=1);

namespace App\Tests\Events;

use App\Common\Position;
use App\Entity\Models\User;
use App\Entity\Tiles\RoomTile;
use App\Entity\Tokens\MonsterToken;
use App\Enums\Direction;
use App\Enums\TurnState;
use App\EventHandler\LogPlayerMovedListener;
use App\Events\PlayerMovedEvent;
use App\Logger\FakeLogger;
use App\Repository\Fake\FakeUserRepository;
use App\Shared\Infrastructure\Inbox\IdempotentConsumer;
use App\Shared\Infrastructure\SystemClock;
use App\Tests\AbstractRepositoryTestCase;
use Doctrine\ORM\EntityManagerInterface;

final class LogMovementTest extends AbstractRepositoryTestCase
{
    public function testLogsPlayerMovement() : void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $clock = new SystemClock();

        $inbox = new IdempotentConsumer($em, $clock);
        $logger = new FakeLogger();
        $userRepository = new FakeUserRepository();

        $user = new User("Karol");
        $userRepository->save($user);

        $listener = new LogPlayerMovedListener($inbox, $logger, $userRepository);

        $listener(new PlayerMovedEvent(
                sessionId: 1,
                commandId: "cmd",
                userId: $user->getId(),
                from: new Position(0, 0),
                to: new Position(-1, 0),
                turnState: TurnState::Normal,
                movesRemaining: 4,
                tilePlaced: new RoomTile([Direction::East]),
                tokenPlaced: new MonsterToken(5)
            )
        );

        self::assertCount(1, $logger->getRecords());
        self::assertStringContainsString($user->getUsername(), $logger->getRecords()[0]['message']);
    }
}
