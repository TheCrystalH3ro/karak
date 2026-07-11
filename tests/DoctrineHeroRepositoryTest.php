<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Models\HeroRecord;

final class DoctrineHeroRepositoryTest extends AbstractRepositoryTestCase
{
    public function testFindHeroById(): void
    {
        $gameSession = $this->fakeGameSession();
        $user = $this->fakeUser();

        $heroRecord = new HeroRecord($gameSession, $user, 7, -6, 3);

        $this->heroRepository->save($heroRecord);

        $found = $this->heroRepository->get($heroRecord->getId());

        self::assertEquals($heroRecord->getId(), $found->getId());
    }

    public function testFindHeroBySessionAndUser(): void
    {
        $gameSession = $this->fakeGameSession();
        $user = $this->fakeUser();

        $heroRecord = new HeroRecord($gameSession, $user, 7, -6, 3);

        $this->heroRepository->save($heroRecord);

        $found = $this->heroRepository->findByGameSessionAndUser($gameSession->getId(), $user->getId());

        self::assertEquals($heroRecord->getId(), $found->getId());
    }

    public function testDontFindOtherUserHero() : void
    {
        $gameSession = $this->fakeGameSession();

        $userA = $this->fakeUser();
        $userB = $this->fakeUser();

        self::assertNotEquals($userA->getId(), $userB->getId());

        $heroRecordA = new HeroRecord($gameSession, $userA, 2, 0, 5);
        $heroRecordB = new HeroRecord($gameSession, $userB, 3, 2, 4);

        $this->heroRepository->save($heroRecordA);
        $this->heroRepository->save($heroRecordB);

        self::assertNotEquals($heroRecordA->getId(), $heroRecordB->getId());

        $foundA = $this->heroRepository->findByGameSessionAndUser($gameSession->getId(), $userA->getId());
        $foundB = $this->heroRepository->findByGameSessionAndUser($gameSession->getId(), $userB->getId());

        self::assertNotNull($foundA);
        self::assertEquals($heroRecordA->getId(), $foundA->getId());

        self::assertNotNull($foundB);
        self::assertEquals($heroRecordB->getId(), $foundB->getId());
    }

    public function testDontFindOtherSessionHero() : void
    {
        $gameSessionA = $this->fakeGameSession();
        $gameSessionB = $this->fakeGameSession();

        $user = $this->fakeUser();

        self::assertNotEquals($gameSessionA->getId(), $gameSessionB->getId());

        $heroRecordA = new HeroRecord($gameSessionA, $user, 2, 0, 5);
        $heroRecordB = new HeroRecord($gameSessionB, $user, 3, 2, 4);

        $this->heroRepository->save($heroRecordA);
        $this->heroRepository->save($heroRecordB);

        self::assertNotEquals($heroRecordA->getId(), $heroRecordB->getId());

        $foundA = $this->heroRepository->findByGameSessionAndUser($gameSessionA->getId(), $user->getId());
        $foundB = $this->heroRepository->findByGameSessionAndUser($gameSessionB->getId(), $user->getId());

        self::assertNotNull($foundA);
        self::assertEquals($heroRecordA->getId(), $foundA->getId());

        self::assertNotNull($foundB);
        self::assertEquals($heroRecordB->getId(), $foundB->getId());
    }

    public function testDontFindNonExistent() : void
    {
        $gameSession = $this->fakeGameSession();
        $user = $this->fakeUser();

        $heroRecord = new HeroRecord($gameSession, $user, 7, -6, 3);

        $this->heroRepository->save($heroRecord);

        $notFound = $this->heroRepository->findByGameSessionAndUser(9999, 9999);

        self::assertNull($notFound);
    }
}
