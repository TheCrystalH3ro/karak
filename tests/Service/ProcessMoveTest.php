<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Common\Position;
use App\Enums\Direction;
use App\Events\PlayerMovedEvent;
use App\Game\FakeTileBag;
use App\Game\FakeTokenBag;
use App\Message\Command\MoveCommand;
use App\Service\ProcessMoveService;
use App\Tests\AbstractRepositoryTestCase;
use Symfony\Component\Uid\Uuid;

final class ProcessMoveTest extends AbstractRepositoryTestCase
{
    public function testEventDispatched() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession(activeUserId: $user->getId());
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::West));

        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = $transport->get();

        self::assertCount(1, $messages);

        $event = $messages[0]->getMessage();

        self::assertInstanceOf(PlayerMovedEvent::class, $event);

        $tileBag = new FakeTileBag();
        $tokenBag = new FakeTokenBag();

        self::assertEquals($user->getId(), $event->userId);
        self::assertEquals($gameSession->getId(), $event->sessionId);
        self::assertEquals(new Position(0, 0), $event->from);
        self::assertEquals(new Position(-1, 0), $event->to);
        self::assertEquals($tileBag->draw(Direction::East), $event->tilePlaced);
        self::assertEquals($tokenBag->draw(), $event->tokenPlaced);
    }

    public function testEventNotDispatchedOnInvalidMove() : void
    {
        $user = $this->fakeUser();
        $gameSession = $this->fakeGameSession(activeUserId: $user->getId());
        $heroRecord = $this->fakeHeroRecord($gameSession, $user);

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $user->getId(), Direction::East));

        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = $transport->get();

        self::assertCount(0, $messages);
    }

    public function testAdvancesActiveUser() : void
    {
        $userA = $this->fakeUser("John");
        $this->fakeUser("Pete");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSession([], $userA->getId());

        $heroRecordA = $this->fakeHeroRecord($gameSession, $userA);
        $heroRecordB = $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->getDungeonState();

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userA->getId(), Direction::West));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertEquals($userB->getId(), $found->getActiveUserId());
        self::assertNotEquals($oldState, $found->getDungeonState());
    }

    public function testNotUsersTurn() : void
    {
        $userA = $this->fakeUser("John");
        $this->fakeUser("Pete");
        $userB = $this->fakeUser("Bob");

        $gameSession = $this->fakeGameSession([], $userA->getId());

        $heroRecordA = $this->fakeHeroRecord($gameSession, $userA);
        $heroRecordB = $this->fakeHeroRecord($gameSession, $userB);

        $oldState = $gameSession->getDungeonState();

        $service = self::getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand(Uuid::v4()->toRfc4122(), $gameSession->getId(), $userB->getId(), Direction::West));

        $found = $this->gameSessionRepository->get($gameSession->getId());

        self::assertEquals($userA->getId(), $found->getActiveUserId());
        self::assertEquals($oldState, $found->getDungeonState());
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
