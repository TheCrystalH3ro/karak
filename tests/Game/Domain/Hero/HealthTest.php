<?php

declare(strict_types=1);

namespace App\Tests\Game\Domain\Hero;

use App\Game\Domain\Hero\Health;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HealthTest extends TestCase
{
    public function testFullHealthStartsAtMax(): void
    {
        $health = Health::full();

        self::assertSame(5, $health->value);
        self::assertSame(5, $health->max);
        self::assertFalse($health->isZero());
    }

    public function testDecreaseDoesNotMutateAndStopsAtZero(): void
    {
        $health = Health::full();

        self::assertSame(4, $health->decrease()->value);
        self::assertSame(5, $health->value);
        self::assertSame(0, $health->decrease(9)->value);
        self::assertTrue($health->decrease(9)->isZero());
    }

    public function testIncreaseStopsAtMax(): void
    {
        self::assertSame(5, Health::of(2)->increase(9)->value);
        self::assertSame(3, Health::of(2)->increase()->value);
    }

    public function testHealFully(): void
    {
        self::assertSame(5, Health::of(1)->healFully()->value);
    }

    public function testValueAboveMaxIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Health::of(6);
    }

    public function testNegativeValueIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Health::of(-1);
    }
}
