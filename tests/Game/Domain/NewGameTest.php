<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Position;
use App\Game\Domain\Hero\Health;
use App\Game\Domain\NewGame;
use App\Game\Domain\PlayerId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class NewGameTest extends TestCase
{
    public function testTheLowestPlayerIdStartsAndEveryoneBeginsOnTheStartTile(): void
    {
        $new = NewGame::standard([new PlayerId(7), new PlayerId(3)]);

        self::assertSame(3, $new->turn->active->value);
        self::assertSame(4, $new->turn->movesRemaining);
        self::assertSame([3, 7], array_keys($new->heroes));

        foreach ($new->heroes as $hero)
        {
            self::assertEquals(new Position(0, 0), $hero->position());
            self::assertSame(Health::MAX, $hero->health()->value);
        }

        $start = $new->dungeon->tileAt(new Position(0, 0));

        foreach (Direction::cases() as $direction)
        {
            self::assertTrue($start->hasOpening($direction));
        }
    }

    public function testASinglePlayerIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        NewGame::standard([new PlayerId(1)]);
    }

    public function testDuplicatePlayersAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        NewGame::standard([new PlayerId(1), new PlayerId(1)]);
    }
}
