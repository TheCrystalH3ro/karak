<?php

declare(strict_types=1);

namespace App\Tests\Request;

use App\Enums\Direction;
use App\Exceptions\LockAcquisitionException;
use App\Message\Command\MoveCommand;
use App\MessageHandler\MoveMessageHandler;
use App\Tests\AbstractWebRequestTestCase;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\SharedLockInterface;
use Symfony\Component\Uid\Uuid;

final class MoveMessageTest extends AbstractWebRequestTestCase
{
    private function createLock(LockFactory $factory, int $sessionId) : SharedLockInterface
    {
        return $factory->createLock('game-session-' . $sessionId);
    }

    public function testInvalidDirectionsReturnsValidationError() : void
    {
        $user = $this->fakeUser();

        $this->authRequest($user, 'POST', '/api/1/move', ['direction' => 'Northwest']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testValidMoveDispatchCommand() : void
    {
        $session = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($session, $user);

        self::assertNotNull($this->heroRepository->findByGameSessionAndUser($session->getId(), $user->getId()));

        $this->authRequest($user, 'POST', '/api/'. $session->getId() .'/move', ['direction' => 'West']);

        self::assertResponseStatusCodeSame(202);

        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = $transport->get();

        self::assertCount(1, $messages);

        $command = $messages[0]->getMessage();

        self::assertInstanceOf(MoveCommand::class, $command);
        self::assertEquals(Direction::West, $command->direction);
        self::assertEquals($user->getId(), $command->userId);
    }

    public function testValidUserDispatchedMoveCommand() : void
    {
        $session = $this->fakeGameSession();

        $userA = $this->fakeUser("User A");
        $this->fakeHeroRecord($session, $userA);

        $userB = $this->fakeUser("User B");
        $this->fakeHeroRecord($session, $userB);

        $this->authRequest($userA, 'POST', '/api/'. $session->getId() .'/move', ['direction' => 'West']);

        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = $transport->get();

        $command = $messages[0]->getMessage();

        self::assertEquals($userA->getId(), $command->userId);
    }

    public function testUserNotInSessionSentMoveCommand() : void
    {
        $session = $this->fakeGameSession();
        $user = $this->fakeUser();

        $this->authRequest($user, 'POST', '/api/'. $session->getId() .'/move', ['direction' => 'West']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testHandlerThrowsWhenLockAlreadyHeld() : void
    {
        $lockFactory = self::getContainer()->get(LockFactory::class);

        $sessionId = 13;

        $lock = $this->createLock($lockFactory, $sessionId);
        $lock->acquire();

        try {
            $this->expectException(LockAcquisitionException::class);

            $handler = self::getContainer()->get(MoveMessageHandler::class);
            $handler(new MoveCommand(Uuid::v4()->toRfc4122(), $sessionId, 0, Direction::North));
        } finally {
            $lock->release();
        }
    }

    public function testLockIsReleasedAfterSuccessfulExecution() : void
    {
        $sessionId = 13;

        $handler = self::getContainer()->get(MoveMessageHandler::class);
        $handler(new MoveCommand(Uuid::v4()->toRfc4122(), $sessionId, 0, Direction::North));

        $lockFactory = self::getContainer()->get(LockFactory::class);
        $lock = $this->createLock($lockFactory, $sessionId);

        self::assertTrue($lock->acquire());
        $lock->release();
    }

    public function testLockOnSessionDoesNotBlockAnother() : void
    {
        $sessionAId = 1;
        $sessionBId = 2;

        $lockFactory = self::getContainer()->get(LockFactory::class);

        $lockA = $this->createLock($lockFactory, $sessionAId);
        $lockA->acquire();

        $lockB = $this->createLock($lockFactory, $sessionBId);

        self::assertTrue($lockB->acquire());

        $lockB->release();
        $lockA->release();
    }
}
