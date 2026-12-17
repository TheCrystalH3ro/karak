<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Game\Application\Command\MoveCommand;
use App\Game\Application\Event\CommandRejectedEvent;
use App\Game\Application\Event\PlayerMovedEvent;
use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\RejectionReason;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Fake\FakeTileDeck;
use App\Game\Infrastructure\Fake\FakeTokenBag;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;
use Symfony\Component\Uid\Uuid;

final class ProcessMoveTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testMovementEventDispatched() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession(activeUserId: $user->id());
        $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));

        $events = $this->relayedEvents();

        self::assertCount(1, $events);

        $event = $events[0];

        self::assertInstanceOf(PlayerMovedEvent::class, $event);

        $tileDeck = new FakeTileDeck();
        $tokenBag = new FakeTokenBag();

        self::assertEquals($user->id(), $event->userId);
        self::assertEquals($gameSession->id(), $event->sessionId);
        self::assertEquals(new Position(0, 0), $event->from);
        self::assertEquals(new Position(-1, 0), $event->to);
        self::assertEquals($tileDeck->draw(Direction::East), $event->tilePlaced);
        self::assertEquals($tokenBag->draw(), $event->tokenPlaced);
        self::assertEquals(TurnState::AwaitingAttack, $event->turnState);
        self::assertEquals(3, $event->movesRemaining);
        self::assertEquals(1, $event->version());
    }

    public function testBlockedMoveIsRejected() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession(activeUserId: $user->id());
        $this->fakeHeroRecord($gameSession, $user);

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::East));

        $events = $this->relayedEvents();

        self::assertCount(1, $events);

        $event = $events[0];

        self::assertInstanceOf(CommandRejectedEvent::class, $event);
        self::assertSame(RejectionReason::MovementBlocked, $event->reason);
        self::assertSame('move', $event->command);
        self::assertSame($user->id(), $event->userId);
        self::assertNull($event->version());
    }

    public function testMoveConsumed() : void
    {
        $user = $this->fakeUser("John");

        $gameSession = $this->fakeGameSessionWithSafeMove($user->id());

        $this->fakeHeroRecord($gameSession, $user);

        $gameSession->dungeonState();

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::West));

        $found = $this->findGame($gameSession->id());

        self::assertEquals(3, $found->movesRemaining());
        self::assertNotEquals(TurnState::AwaitingAttack, $gameSession->turnState());
    }

    public function testNotUsersTurnIsRejectedAndNothingChanges() : void
    {
        $userA = $this->fakeUser("John");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSession([], $userA->id());

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->dungeonState();

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $userB->id(), Direction::West));

        $found = $this->findGame($gameSession->id());

        self::assertSame($userA->id(), $found->activeUserId());
        self::assertEquals($oldState, $found->dungeonState());
        self::assertSame(0, $found->stateVersion());

        $event = $this->relayedEvents()[0];

        self::assertInstanceOf(CommandRejectedEvent::class, $event);
        self::assertSame(RejectionReason::NotYourTurn, $event->reason);
    }

    public function testInvalidMoveWontSave() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession([], $user->id());
        $this->fakeHeroRecord($gameSession, $user);

        $oldState = $gameSession->dungeonState();

        $this->handle(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->id(), $user->id(), Direction::East));

        $found = $this->findGame($gameSession->id());

        self::assertEquals($oldState, $found->dungeonState());
    }
}
