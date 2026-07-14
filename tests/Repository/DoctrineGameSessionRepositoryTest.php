<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Enums\GameState;
use App\Tests\AbstractRepositoryTestCase;

final class DoctrineGameSessionRepositoryTest extends AbstractRepositoryTestCase
{
    public function testFindActiveUserSession() : void
    {
        $gameSession = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($gameSession, $user);

        $foundSession = $this->gameSessionRepository->findActiveByUserId($user->getId());

        self::assertNotNull($foundSession);
        self::assertEquals($gameSession->getId(), $foundSession->getId());
    }

    public function testDontFindFinishedSession() : void
    {
        $gameSession = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($gameSession, $user);

        $gameSession->finish();
        $this->gameSessionRepository->save($gameSession);

        self::assertEquals($gameSession->getGameStatus(), GameState::Finished);

        $notFound = $this->gameSessionRepository->findActiveByUserId($user->getId());

        self::assertNull($notFound);
    }

    public function testDontFindOtherUserSession() : void
    {
        $gameSessionA = $this->fakeGameSession();
        $gameSessionB = $this->fakeGameSession();

        $userA = $this->fakeUser("A");
        $userB = $this->fakeUser("B");

        $this->fakeHeroRecord($gameSessionA, $userA);
        $this->fakeHeroRecord($gameSessionB, $userB);

        self::assertNotEquals($gameSessionA->getId(), $gameSessionB->getId());
        self::assertNotEquals($userA->getId(), $userB->getId());

        $foundA = $this->gameSessionRepository->findActiveByUserId($userA->getId());
        $foundB = $this->gameSessionRepository->findActiveByUserId($userB->getId());

        self::assertNotNull($foundA);
        self::assertNotNull($foundB);

        self::assertEquals($gameSessionA->getId(), $foundA->getId());
        self::assertEquals($gameSessionB->getId(), $foundB->getId());
    }

    public function testFindOnlyActiveSession() : void
    {
        $gameSessionA = $this->fakeGameSession();
        $user = $this->fakeUser();
        $this->fakeHeroRecord($gameSessionA, $user);

        $gameSessionA->finish();
        $this->gameSessionRepository->save($gameSessionA);

        $gameSessionB = $this->fakeGameSession();
        $this->fakeHeroRecord($gameSessionB, $user);

        self::assertNotEquals($gameSessionA->getId(), $gameSessionB->getId());

        $found = $this->gameSessionRepository->findActiveByUserId($user->getId());

        self::assertNotNull($found);
        self::assertEquals($gameSessionB->getId(), $found->getId());
    }
}
