<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Combat;

use App\Game\Domain\Combat\DiceRoll;
use App\Game\Domain\Combat\DiceRolls;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DiceTest extends TestCase
{
    public function testBoundsAreAccepted(): void
    {
        self::assertSame(1, DiceRoll::of(1)->value);
        self::assertSame(6, DiceRoll::of(6)->value);
    }

    public function testZeroIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DiceRoll::of(0);
    }

    public function testSevenIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DiceRoll::of(7);
    }

    public function testRollsKnowTheirTotalAndValues(): void
    {
        $rolls = new DiceRolls(DiceRoll::of(4), DiceRoll::of(6));

        self::assertSame(10, $rolls->total());
        self::assertSame([4, 6], $rolls->values());
    }

    public function testEmptyRollsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new DiceRolls();
    }
}
