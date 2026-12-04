<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Common\Position;
use App\Enums\Direction;
use App\Enums\RejectionReason;
use App\Enums\TurnState;
use App\Events\CommandRejectedEvent;
use App\Events\PlayerMovedEvent;
use App\Game\FakeTileBag;
use App\Game\FakeTokenBag;
use App\Message\Command\MoveCommand;
use App\Service\ProcessMoveService;
use App\Tests\AbstractRepositoryTestCase;
use Symfony\Component\Uid\Uuid;

final class ProcessMoveTest extends AbstractRepositoryTestCase
{
    public function testMovementEventDispatched() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession(activeUserId: $user->getId());
        $this->fakeHeroRecord($gameSession, $user);

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        $events = $this->relayedEvents();

        self::assertCount(1, $events);

        $event = $events[0];

        self::assertInstanceOf(PlayerMovedEvent::class, $event);

        $tileBag = new FakeTileBag();
        $tokenBag = new FakeTokenBag();

        self::assertEquals($user->getId(), $event->userId);
        self::assertEquals($gameSession->getId(), $event->sessionId);
        self::assertEquals(new Position(0, 0), $event->from);
        self::assertEquals(new Position(-1, 0), $event->to);
        self::assertEquals($tileBag->draw(Direction::East), $event->tilePlaced);
        self::assertEquals($tokenBag->draw(), $event->tokenPlaced);
        self::assertEquals(TurnState::AwaitingAttack, $event->turnState);
        self::assertEquals(3, $event->movesRemaining);
        self::assertEquals(1, $event->getVersion());
    }

    public function testBlockedMoveIsRejected() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession(activeUserId: $user->getId());
        $this->fakeHeroRecord($gameSession, $user);

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::East));

        $events = $this->relayedEvents();

        self::assertCount(1, $events);

        $event = $events[0];

        self::assertInstanceOf(CommandRejectedEvent::class, $event);
        self::assertSame(RejectionReason::MovementBlocked, $event->reason);
        self::assertSame('move', $event->command);
        self::assertSame($user->getId(), $event->userId);
        self::assertNull($event->getVersion());
    }

    public function testMoveConsumed() : void
    {
        $user = $this->fakeUser("John");

        $gameSession = $this->fakeGameSessionWithSafeMove($user->getId());

        $this->fakeHeroRecord($gameSession, $user);

        $gameSession->getDungeonState();

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertEquals(3, $found->getMovesRemaining());
        self::assertNotEquals(TurnState::AwaitingAttack, $gameSession->getTurnState());
    }

    public function testNotUsersTurnIsRejectedAndNothingChanges() : void
    {
        $userA = $this->fakeUser("John");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSession([], $userA->getId());

        $this->fakeHeroRecord($gameSession, $userA);
        $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->getDungeonState();

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userB->getId(), Direction::West));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertSame($userA->getId(), $found->getActiveUserId());
        self::assertEquals($oldState, $found->getDungeonState());
        self::assertSame(0, $found->getStateVersion());

        $event = $this->relayedEvents()[0];

        self::assertInstanceOf(CommandRejectedEvent::class, $event);
        self::assertSame(RejectionReason::NotYourTurn, $event->reason);
    }

    public function testInvalidMoveWontSave() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession([], $user->getId());
        $this->fakeHeroRecord($gameSession, $user);

        $oldState = $gameSession->getDungeonState();

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::East));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertEquals($oldState, $found->getDungeonState());
    }
}
