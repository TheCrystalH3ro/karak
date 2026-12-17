<?php

declare(strict_types=1);

namespace App\Tests\Request;

use App\Game\Application\Command\MoveCommand;
use App\Game\Domain\Dungeon\Direction;
use App\Tests\AbstractWebRequestTestCase;
use App\Tests\Support\GameFixtures;

final class MoveMessageTest extends AbstractWebRequestTestCase
{
    use GameFixtures;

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

        $this->authRequest($user, 'POST', '/api/'. $session->id() .'/move', ['direction' => 'West']);

        self::assertResponseStatusCodeSame(202);

        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = $transport->get();

        self::assertCount(1, $messages);

        $command = $messages[0]->getMessage();

        self::assertInstanceOf(MoveCommand::class, $command);
        self::assertEquals(Direction::West, $command->direction);
        self::assertEquals($user->id(), $command->userId);
    }

    public function testValidUserDispatchedMoveCommand() : void
    {
        $session = $this->fakeGameSession();

        $userA = $this->fakeUser("User A");
        $this->fakeHeroRecord($session, $userA);

        $userB = $this->fakeUser("User B");
        $this->fakeHeroRecord($session, $userB);

        $this->authRequest($userA, 'POST', '/api/'. $session->id() .'/move', ['direction' => 'West']);

        $transport = self::getContainer()->get('messenger.transport.async');
        $messages = $transport->get();

        $command = $messages[0]->getMessage();

        self::assertEquals($userA->id(), $command->userId);
    }

    public function testUserNotInSessionSentMoveCommand() : void
    {
        $session = $this->fakeGameSession();
        $user = $this->fakeUser();

        $this->authRequest($user, 'POST', '/api/'. $session->id() .'/move', ['direction' => 'West']);

        self::assertResponseStatusCodeSame(404);
    }
}
