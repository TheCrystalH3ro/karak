<?php

declare(strict_types=1);

namespace App\Tests\Persistence;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\User;
use App\Enums\GameState;
use PHPUnit\Framework\TestCase;

final class EntityModelTest extends TestCase
{
    private function fakeGameSession(int $activeUserId = 0) : GameSession
    {
        return new GameSession([], $activeUserId, GameState::Active);
    }

    private function fakeUser() : User
    {
        return new User("test");
    }

    private function fakeHeroRecord(GameSession $session, User $user) : HeroRecord
    {
        return new HeroRecord($session, $user, 0, 0, 5);
    }

    public function testGetHero()
    {
        $heroRecord = new HeroRecord($this->fakeGameSession(), $this->fakeUser(), 5, -2, 4);
        $hero = $heroRecord->toHero();

        self::assertEquals(new Position(5, -2), $hero->getPosition());
        self::assertEquals(4, $hero->getHealth());
    }

    public function testUpdateFromHero()
    {
        $heroRecord = new HeroRecord($this->fakeGameSession(), $this->fakeUser(), 5, -2, 4);
        $hero = new Hero(new Position(-3, 4), 2);

        $heroRecord->updateFromHero($hero);

        self::assertEquals($hero, $heroRecord->toHero());
    }

    public function testAdvanceTurn()
    {
        $userA = $this->fakeUser();
        $userA->setId(14);

        $userB = $this->fakeUser();
        $userB->setId(27);

        $session = $this->fakeGameSession($userA->getId());

        $this->fakeHeroRecord($session, $userA);
        $this->fakeHeroRecord($session, $userB);

        self::assertEquals($userA->getId(), $session->getActiveUserId());

        $session->endTurnNow();

        self::assertEquals($userB->getId(), $session->getActiveUserId());
    }

    public function testTurnEndsWhenAllMovesUsed()
    {
        $userA = $this->fakeUser();
        $userA->setId(14);

        $userB = $this->fakeUser();
        $userB->setId(27);

        $session = $this->fakeGameSession($userA->getId());

        $this->fakeHeroRecord($session, $userA);
        $this->fakeHeroRecord($session, $userB);

        $moveCount = 4;

        for($i = 0; $i < $moveCount; $i++)
        {
            self::assertEquals($userA->getId(), $session->getActiveUserId());
            $session->consumeMove();
        }

        self::assertEquals($userB->getId(), $session->getActiveUserId());
    }

    public function testFinish()
    {
        $session = $this->fakeGameSession();
        $session->finish();

        self::assertEquals(GameState::Finished, $session->getGameStatus());
    }
}
