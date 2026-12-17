<?php

declare(strict_types=1);

namespace App\Tests\Game\Infrastructure\ReadModel;

use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\GameId;
use App\Game\Domain\GameStatus;
use App\Game\Domain\PlayerId;
use App\Game\Domain\Turn\TurnState;
use App\Game\Infrastructure\Persistence\GameRecord;
use App\Game\Infrastructure\ReadModel\DbalGameAccess;
use App\Identity\User;
use App\Tests\AbstractRepositoryTestCase;
use App\Tests\Support\GameFixtures;

final class DbalGameAcessTest extends AbstractRepositoryTestCase
{
    use GameFixtures;

    public function testReturnsTheTurnForAnyPlayerOfTheGame(): void
    {
        [$game, $alice, $bob] = $this->game();

        $turn = $this->access()->turnFor(new GameId($game->id()), new PlayerId($bob->id()));

        self::assertSame(GameStatus::Active, $turn->status);
        self::assertSame($alice->id(), $turn->active->value);
        self::assertSame(TurnState::AwaitingAttack, $turn->state);
    }

    public function testAnOutsiderAndAnUnknownGameGetNothing(): void
    {
        [$game] = $this->game();
        $outsider = $this->fakeUser('eve');

        self::assertNull($this->access()->turnFor(new GameId($game->id()), new PlayerId($outsider->id())));
        self::assertNull($this->access()->turnFor(new GameId(99999), new PlayerId($outsider->id())));
    }

    public function testIsPlayerMatchesMembership(): void
    {
        [$game, $alice] = $this->game();
        $outsider = $this->fakeUser('eve');

        self::assertTrue($this->access()->isPlayer(new GameId($game->id()), new PlayerId($alice->id())));
        self::assertFalse($this->access()->isPlayer(new GameId($game->id()), new PlayerId($outsider->id())));
    }

    private function access(): DbalGameAccess
    {
        return new DbalGameAccess($this->em->getConnection());
    }

    /** @return array{0: GameRecord, 1: User, 2: User} */
    private function game(): array
    {
        $alice = $this->fakeUser('alice');
        $bob = $this->fakeUser('bob');
        $game = $this->fakeGameSession(activeUserId: $alice->id());

        $this->fakeHeroRecord($game, $alice);
        $this->fakeHeroRecord($game, $bob);
        $this->setTurn($game, TurnState::AwaitingAttack, new Position(0, 0));

        return [$game, $alice, $bob];
    }
}
