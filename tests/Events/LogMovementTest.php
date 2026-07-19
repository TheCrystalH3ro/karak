<?php

declare(strict_types=1);

namespace App\Tests\Events;

use App\Common\Position;
use App\Entity\Models\User;
use App\Entity\Tiles\RoomTile;
use App\Entity\Tokens\MonsterToken;
use App\Enums\Direction;
use App\EventHandler\LogPlayerMovedListener;
use App\Events\PlayerMovedEvent;
use App\Logger\FakeLogger;
use App\Repository\Fake\FakeUserRepository;
use App\Tests\AbstractRepositoryTestCase;

final class LogMovementTest extends AbstractRepositoryTestCase
{
    public function testLogsPlayerMovement() : void
    {
        $logger = new FakeLogger();
        $userRepository = new FakeUserRepository();

        $user = new User("Karol");
        $userRepository->save($user);

        $listener = new LogPlayerMovedListener($logger, $userRepository);

        $listener(new PlayerMovedEvent(
                userId: $user->getId(),
                sessionId: 1,
                from: new Position(0, 0),
                to: new Position(-1, 0),
                tilePlaced: new RoomTile([Direction::East]),
                tokenPlaced: new MonsterToken(5)
            )
        );

        self::assertCount(1, $logger->getRecords());
        self::assertStringContainsString($user->getUsername(), $logger->getRecords()[0]['message']);
    }
}
