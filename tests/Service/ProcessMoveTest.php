<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enums\Direction;
use App\Message\Command\MoveCommand;
use App\Service\ProcessMoveService;
use App\Tests\AbstractRepositoryTestCase;
use Symfony\Component\Uid\Uuid;

final class ProcessMoveTest extends AbstractRepositoryTestCase
{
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
