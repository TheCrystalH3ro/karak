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
use App\Serializer\InventorySerializer;
use App\Serializer\ItemSerializer;
use App\Service\ProcessMoveService;
use App\Service\TurnGuard;
use App\Tests\AbstractRepositoryTestCase;
use Psr\Log\LoggerInterface;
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

        $itemSerializer = new ItemSerializer();

        $service = new ProcessMoveService(new MessageBus(), self::getContainer()->get(LoggerInterface::class), new InventorySerializer($itemSerializer), $itemSerializer, $dungeonServiceFactory, $dungeonSerializer, $commandRepository, $sessionRepository, $heroRepository, $unitOfWork, new TurnGuard());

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

        $itemSerializer = new ItemSerializer();

        $service = new ProcessMoveService(new MessageBus(), self::getContainer()->get(LoggerInterface::class), new InventorySerializer($itemSerializer), $itemSerializer, $dungeonServiceFactory, $dungeonSerializer, $commandRepository, $sessionRepository, $heroRepository, $unitOfWork, new TurnGuard());

        $session = $this->fakeGameSession(gameSessionRepository: $sessionRepository);
        $user = $this->fakeUser(userRepository: $userRepository);
        $hero = $this->fakeHeroRecord($session, $user, heroRepository: $heroRepository);

        $service->execute(new MoveCommand("test", $session->getId(), $user->getId(), Direction::East));

        self::assertEquals(0, $unitOfWork->getCommitCount());
    }

    public function testIdempotency()
    {
        $user = $this->fakeUser("A");

        $session = $this->fakeGameSessionWithSafeMove(activeUserId: $user->getId());

        $this->fakeHeroRecord($session, $user);

        $moveService = $this->getContainer()->get(ProcessMoveService::class);

        $moveService->execute(new MoveCommand("move", $session->getId(), $user->getId(), Direction::West));

        self::assertEquals(3, $session->getMovesRemaining());

        $moveService->execute(new MoveCommand("move", $session->getId(), $user->getId(), Direction::West));

        self::assertEquals(3, $session->getMovesRemaining());

        $moveService->execute(new MoveCommand("move2", $session->getId(), $user->getId(), Direction::West));

        self::assertEquals(2, $session->getMovesRemaining());
    }
}
