<?php

declare(strict_types=1);

namespace App\Tests\Events;

use App\Game\Application\Event\PlayerMovedEvent;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Dungeon\Tiles\RoomTile;
use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Fake\FakeLogger;
use App\Identity\Infrastructure\FakeUserRepository;
use App\Identity\User;
use App\Logging\LogPlayerMovedListener;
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
                userId: $user->id(),
                from: new Position(0, 0),
                to: new Position(-1, 0),
                turnState: TurnState::Normal,
                movesRemaining: 4,
                tilePlaced: new RoomTile([Direction::East]),
                tokenPlaced: new MonsterToken(5)
            )
        );

        self::assertCount(1, $logger->getRecords());
        self::assertStringContainsString($user->username(), $logger->getRecords()[0]['message']);
    }
}
