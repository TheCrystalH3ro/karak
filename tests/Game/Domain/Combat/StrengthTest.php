<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Combat;

use App\Game\Domain\Combat\CombatResult;
use App\Game\Domain\Combat\Strength;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StrengthTest extends TestCase
{
    public function testOutcomeComparesTheDiceTotalWithTheStrength(): void
    {
        $strength = Strength::of(9);

        self::assertSame(CombatResult::VICTORY, $strength->outcomeFor(10));
        self::assertSame(CombatResult::DRAW, $strength->outcomeFor(9));
        self::assertSame(CombatResult::DEFEAT, $strength->outcomeFor(8));
    }

    public function testStrengthBelowOneIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Strength::of(0);
    }
}
