<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Dungeon;

use App\Game\Domain\Dungeon\Direction;
use App\Game\Domain\Dungeon\Exits;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ExitsTest extends TestCase
{
    public function testDuplicatesAreRemovedAndOrderIsKept(): void
    {
        $exits = new Exits(Direction::West, Direction::North, Direction::West);

        self::assertSame([Direction::West, Direction::North], $exits->all());
    }

    public function testHasReportsOnlyOpenSides(): void
    {
        $exits = new Exits(Direction::North, Direction::South);

        self::assertTrue($exits->has(Direction::North));
        self::assertFalse($exits->has(Direction::East));
    }

    public function testEmptyExitsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Exits();
    }
}
