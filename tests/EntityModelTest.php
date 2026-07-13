<?php

declare(strict_types=1);

namespace App\Tests;

use App\Common\Position;
use App\Entity\Hero;
use App\Entity\Models\GameSession;
use App\Entity\Models\HeroRecord;
use App\Entity\Models\User;
use App\Enums\GameState;
use PHPUnit\Framework\TestCase;

final class EntityModelTest extends TestCase
{
    private function fakeGameSession() : GameSession
    {
        return new GameSession([], 0, GameState::Active);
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
        $session = $this->fakeGameSession();
        $session->advanceTurn(2);

        self::assertEquals(2, $session->getActiveUserId());
    }

    public function testFinish()
    {
        $session = $this->fakeGameSession();
        $session->finish();

        self::assertEquals(GameState::Finished, $session->getGameStatus());
    }
}
