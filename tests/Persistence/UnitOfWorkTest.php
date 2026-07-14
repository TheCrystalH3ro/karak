<?php

declare(strict_types=1);

namespace App\Tests\Persistence;

use App\Enums\Direction;
use App\Factory\DungeonServiceFactory;
use App\Game\FakeDice;
use App\Game\FakeTileBag;
use App\Game\FakeTokenBag;
use App\Message\Command\MoveCommand;
use App\Persistence\Fake\FakeUnitOfWork;
use App\Repository\Fake\FakeGameSessionRepository;
use App\Repository\Fake\FakeHeroRepository;
use App\Repository\Fake\FakeProcessedCommandRepository;
use App\Repository\Fake\FakeUserRepository;
use App\Serializer\DungeonSerializer;
use App\Service\ProcessMoveService;
use App\Tests\AbstractRepositoryTestCase;
use Symfony\Component\Messenger\MessageBus;

final class UnitOfWorkTest extends AbstractRepositoryTestCase
{
    public function testCommitCalledOnlyOnceOnSuccess()
    {
        $unitOfWork = new FakeUnitOfWork();

        $commandRepository =  new FakeProcessedCommandRepository();
        $sessionRepository = new FakeGameSessionRepository();
        $heroRepository =  new FakeHeroRepository();
        $userRepository = new FakeUserRepository();

        $dungeonSerializer = new DungeonSerializer();
        $dungeonServiceFactory = new DungeonServiceFactory($dungeonSerializer, new FakeTileBag(), new FakeTokenBag(), new FakeDice());

        $service = new ProcessMoveService(new MessageBus(), $unitOfWork, $commandRepository, $sessionRepository, $heroRepository, $dungeonServiceFactory, $dungeonSerializer);

        $user = $this->fakeUser(userRepository: $userRepository);
        $session = $this->fakeGameSession(activeUserId: $user->getId(), gameSessionRepository: $sessionRepository);
        $hero = $this->fakeHeroRecord($session, $user, heroRepository: $heroRepository);

        $service->execute(new MoveCommand("test", $session->getId(), $user->getId(), Direction::West));

        self::assertEquals(1, $unitOfWork->getCommitCount());

        $service->execute(new MoveCommand("test", $session->getId(), $user->getId(), Direction::East));

        self::assertEquals(1, $unitOfWork->getCommitCount());
    }

    public function testCommitNotCalledOnlyOnFail()
    {
        $unitOfWork = new FakeUnitOfWork();

        $commandRepository =  new FakeProcessedCommandRepository();
        $sessionRepository = new FakeGameSessionRepository();
        $heroRepository =  new FakeHeroRepository();
        $userRepository = new FakeUserRepository();

        $dungeonSerializer = new DungeonSerializer();
        $dungeonServiceFactory = new DungeonServiceFactory($dungeonSerializer, new FakeTileBag(), new FakeTokenBag(), new FakeDice());

        $service = new ProcessMoveService(new MessageBus(), $unitOfWork, $commandRepository, $sessionRepository, $heroRepository, $dungeonServiceFactory, $dungeonSerializer);

        $session = $this->fakeGameSession(gameSessionRepository: $sessionRepository);
        $user = $this->fakeUser(userRepository: $userRepository);
        $hero = $this->fakeHeroRecord($session, $user, heroRepository: $heroRepository);

        $service->execute(new MoveCommand("test", $session->getId(), $user->getId(), Direction::East));

        self::assertEquals(0, $unitOfWork->getCommitCount());
    }

    public function testIdempotency()
    {
        $userA = $this->fakeUser("A");
        $userB = $this->fakeUser("B");

        $session = $this->fakeGameSession(activeUserId: $userA->getId());

        $heroA = $this->fakeHeroRecord($session, $userA);
        $heroB = $this->fakeHeroRecord($session, $userB);

        $service = $this->getContainer()->get(ProcessMoveService::class);

        $service->execute(new MoveCommand("test", $session->getId(), $userA->getId(), Direction::West));
        $service->execute(new MoveCommand("test", $session->getId(), $userB->getId(), Direction::West));

        self::assertEquals($userB->getId(), $session->getActiveUserId());
    }
}
