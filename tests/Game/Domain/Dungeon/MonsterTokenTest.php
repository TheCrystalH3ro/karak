<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Dungeon;

use App\Game\Domain\Dungeon\Tokens\MonsterToken;
use App\Game\Domain\Item\Weapon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MonsterTokenTest extends TestCase
{
    public function testStrengthReturnsCorrectValue(): void
    {
        $token = new MonsterToken(7);

        self::assertSame(7, $token->strength()->value);
    }

    public function testSerializationKeepsTheStrengthAsANumber(): void
    {
        self::assertSame(
            ['type' => 'monster', 'strength' => 7, 'drop' => ['type' => 'weapon', 'bonus' => 2]],
            (new MonsterToken(7, new Weapon(2)))->serialize()
        );
    }

    public function testPublicFormHidesTheDrop(): void
    {
        self::assertSame(['type' => 'monster', 'strength' => 7], (new MonsterToken(7, new Weapon(2)))->toPublicArray());
    }

    public function testZeroStrengthIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MonsterToken(0);
    }
}
